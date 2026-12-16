<?php

namespace App\Console\Commands;

use App\Models\ProcessingJob;
use App\Services\ProcessingTools;
use App\Services\PythonService;
use Illuminate\Console\Command;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class SyncProcessingJobs extends Command
{
    protected $signature = 'jobs:sync-status';

    protected $description = 'Refresh the processing status of recent fileTool jobs';

    public function handle(PythonService $pythonService): int
    {
        $jobs = ProcessingJob::where(fn ($query) => $query
            ->whereIn('status', ProcessingJob::ACTIVE)
            ->orWhere(fn ($recent) => $recent->whereIn('status', ['SUCCESS', 'FAILURE'])
                ->whereNull('processing_ms')->where('finished_at', '>=', now()->subHour())))
            ->orderByRaw("CASE WHEN status IN ('SUCCESS', 'FAILURE') THEN 1 ELSE 0 END")
            ->orderBy('updated_at')
            ->orderBy('id')
            ->limit(100)
            ->get(['id', 'operation', 'created_at']);

        foreach ($jobs as $job) {
            $family = ProcessingTools::family($job->operation);
            try {
                $result = $pythonService->getJobStatus($job->id, timeout: 2, family: $family);
                $status = $result['status'];
            } catch (HttpExceptionInterface $error) {
                if ($family === 'image' && $error->getStatusCode() === 404) {
                    ProcessingJob::recordStatus($job->id, 'EXPIRED');

                    continue;
                }

                $this->warn('The processing service could not be reached. Unchecked jobs will be retried.');

                return self::FAILURE;
            }

            if ($status === 'PENDING' && $job->created_at->lte(now()->subDay())) {
                $status = 'EXPIRED';
            }
            ProcessingJob::recordStatus($job->id, $status, $result['timing'] ?? []);
        }

        $this->info(sprintf('Checked %d processing jobs.', $jobs->count()));

        return self::SUCCESS;
    }
}
