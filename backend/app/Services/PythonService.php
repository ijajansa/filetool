<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

class PythonService
{
    protected function client(): PendingRequest
    {
        $client = Http::baseUrl(config('services.filetool_python.base_url'))
            ->connectTimeout(5)
            ->timeout(30)
            ->acceptJson();

        $token = config('services.filetool_python.internal_token');

        return filled($token) ? $client->withToken($token) : $client;
    }

    public function health(): array
    {
        $health = $this->send(fn () => $this->client()->connectTimeout(1)->timeout(2)->get('/health'))->json();

        return is_array($health) ? $health : [];
    }

    public function operations(): array
    {
        $metrics = $this->send(fn () => $this->client()->connectTimeout(1)->timeout(3)->get('/internal/operations'))->json();

        return is_array($metrics) ? $metrics : [];
    }

    public function setWorkerPaused(bool $paused): void
    {
        $this->send(fn () => $this->client()->connectTimeout(1)->timeout(5)
            ->withQueryParameters(['paused' => $paused ? 'true' : 'false'])
            ->post('/internal/workers'));
    }

    /**
     * @return array{success: bool, output: string, valid?: bool}
     */
    public function formatCode(string $endpoint, string $content): array
    {
        $result = $this->send(fn () => $this->client()->timeout(15)->post('/api/code-tools/'.$endpoint, [
            'content' => $content,
        ]))->json();

        abort_unless(is_array($result) && is_string($result['output'] ?? null), 502, 'Invalid response from the code processing service.');

        return $result;
    }

    public function cleanup(): int
    {
        $hours = SystemControls::current()['retention_hours'];
        $result = $this->send(fn () => $this->client()
            ->withQueryParameters(['retention_hours' => $hours])
            ->post('/internal/cleanup'))->json();

        return (int) ($result['removed_jobs'] ?? 0);
    }

    /**
     * @param  list<UploadedFile>  $files
     */
    public function submit(
        string $endpoint,
        string $fileField,
        array $files,
        array $fields = [],
        array $query = [],
        ?int $maxPdfPages = null,
        string $family = 'pdf',
    ): array {
        $request = $this->client()->withQueryParameters($query);
        if ($maxPdfPages !== null) {
            $request->withHeaders(['X-FileTool-Max-Pages' => (string) $maxPdfPages]);
        }
        foreach ($fields as $name => $value) {
            foreach ((array) $value as $part) {
                if ($part !== null) {
                    $request->attach($name, is_bool($part) ? ($part ? 'true' : 'false') : (string) $part);
                }
            }
        }

        $streams = [];
        try {
            foreach ($files as $file) {
                $stream = fopen($file->getRealPath(), 'rb');
                $streams[] = $stream;
                $request->attach($fileField, $stream, $file->getClientOriginalName());
            }

            $result = $this->send(fn () => $request->post("/api/{$family}/{$endpoint}"))->json();
            abort_unless(is_array($result) && isset($result['job_id']), 502, 'Invalid response from the processing service.');

            return $result;
        } finally {
            foreach ($streams as $stream) {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        }
    }

    public function getJobStatus(string $jobId, int $timeout = 30, string $family = 'pdf'): array
    {
        $status = $this->send(fn () => $this->client()
            ->connectTimeout(min($timeout, 5))
            ->timeout($timeout)
            ->get("/api/{$family}/status/{$jobId}"))->json();
        abort_unless(is_array($status) && is_string($status['status'] ?? null), 502, 'Invalid response from the processing service.');

        // Some processing tasks report application errors inside a completed result.
        if (($status['result']['success'] ?? null) === false) {
            $status['status'] = 'FAILURE';
            $status['error'] = $status['result']['message'] ?? 'PDF processing failed.';
            unset($status['result']);
        }

        return $status;
    }

    public function download(string $endpoint, string $jobId, string $family = 'pdf'): Response
    {
        return $this->send(fn () => $this->client()
            ->withOptions(['stream' => true, 'read_timeout' => 30])
            ->get("/api/{$family}/{$endpoint}/{$jobId}"));
    }

    public function scanPreview(string $jobId, int $page): Response
    {
        return $this->send(fn () => $this->client()
            ->withOptions(['stream' => true, 'read_timeout' => 30])
            ->get("/api/image/preview/{$jobId}/{$page}"));
    }

    private function send(callable $request): Response
    {
        try {
            $response = $request();
        } catch (ConnectionException $exception) {
            abort(503, 'The processing service is temporarily unavailable.');
        }

        if ($response->status() === 503 && is_string($response->json('detail'))) {
            abort(503, $response->json('detail'));
        }
        if ($response->clientError()) {
            $detail = $response->json('detail');
            $message = is_array($detail) ? ($detail[0]['msg'] ?? null) : $detail;
            abort($response->status(), is_string($message) ? $message : 'The processing service could not accept the request.');
        }
        abort_unless($response->successful(), 502, 'The processing service could not complete the request.');

        return $response;
    }
}
