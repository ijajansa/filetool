<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DeveloperGenerators
{
    public function generate(string $task, string $content): string
    {
        if ($task === 'sitemap_xml_generator') {
            return $this->sitemap($content);
        }
        if (in_array($task, ['image_to_base64', 'base64_to_image'], true)) {
            return $this->base64($task, trim($content));
        }
        if ($task === 'curl_to_php_python_javascript') {
            return $this->curl($content);
        }

        $data = json_decode($content, true);
        if (! is_array($data)) {
            throw ValidationException::withMessages(['content' => 'Enter valid JSON options for this generator.']);
        }

        return match ($task) {
            'htaccess_generator' => $this->htaccess($data),
            'robots_txt_generator' => $this->robots($data),
            'laravel_migration_generator' => $this->migration($data),
            'laravel_model_generator' => $this->model($data),
            'laravel_seeder_generator' => $this->seeder($data),
            'laravel_validation_generator' => $this->validation($data),
            default => throw ValidationException::withMessages(['content' => 'Unsupported generator.']),
        };
    }

    private function sitemap(string $content): string
    {
        $domain = trim($content);
        if (! str_contains($domain, '://')) {
            $domain = 'https://'.$domain;
        }

        $parts = parse_url($domain);
        $host = strtolower($parts['host'] ?? '');
        $scheme = strtolower($parts['scheme'] ?? '');
        $port = $parts['port'] ?? null;
        if (! filter_var($domain, FILTER_VALIDATE_URL) || ! in_array($scheme, ['http', 'https'], true)
            || $host === '' || filter_var($host, FILTER_VALIDATE_IP) || isset($parts['user']) || isset($parts['pass'])
            || ($port !== null && ! in_array($port, [80, 443], true))) {
            throw ValidationException::withMessages(['content' => 'Enter a public website domain, such as https://example.com.']);
        }

        $this->assertPublicHost($host);
        $origin = $scheme.'://'.$host.(($port !== null && ! in_array([$scheme, $port], [['http', 80], ['https', 443]], true)) ? ':'.$port : '');
        $startPath = $parts['path'] ?? '/';
        $startUrl = $this->canonicalCrawlUrl($origin, $startPath);
        $queue = [$startUrl];
        $visited = [];
        $maxPages = 50;
        $accessiblePages = 0;

        while ($queue !== [] && count($visited) < $maxPages) {
            $url = array_shift($queue);
            if (isset($visited[$url])) {
                continue;
            }
            $visited[$url] = true;

            try {
                $this->assertPublicHost($host);
                $response = Http::timeout(2)->connectTimeout(1)->withoutRedirecting()
                    ->withHeaders(['User-Agent' => 'fileTool-SitemapCrawler/1.0'])
                    ->get($url);
            } catch (\Throwable) {
                continue;
            }

            if (! $response->successful() || ! str_contains(strtolower($response->header('Content-Type', '')), 'text/html')
                || strlen($response->body()) > 1_000_000) {
                continue;
            }
            $accessiblePages++;

            $document = new \DOMDocument;
            $previous = libxml_use_internal_errors(true);
            $document->loadHTML('<?xml encoding="UTF-8">'.$response->body(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);

            foreach ($document->getElementsByTagName('a') as $anchor) {
                $href = trim($anchor->getAttribute('href'));
                $nextUrl = $this->resolveCrawlUrl($href, $url, $origin);
                if ($nextUrl !== null && ! isset($visited[$nextUrl]) && ! in_array($nextUrl, $queue, true)) {
                    $queue[] = $nextUrl;
                }
            }
        }

        if ($accessiblePages === 0) {
            throw ValidationException::withMessages(['content' => 'No pages could be reached on this website. Check the domain and try again.']);
        }

        $urls = array_keys($visited);
        $entries = [];
        foreach ($urls as $url) {
            $entries[] = "  <url>\n    <loc>".htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8')."</loc>\n  </url>";
        }

        return "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n".implode("\n", $entries)."\n</urlset>\n";
    }

    private function assertPublicHost(string $host): void
    {
        $addresses = [];
        foreach (dns_get_record($host, DNS_A | DNS_AAAA) ?: [] as $record) {
            if (isset($record['ip'])) {
                $addresses[] = $record['ip'];
            } elseif (isset($record['ipv6'])) {
                $addresses[] = $record['ipv6'];
            }
        }

        if ($addresses === []) {
            throw ValidationException::withMessages(['content' => 'The domain did not resolve to a public IP address.']);
        }
        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw ValidationException::withMessages(['content' => 'Only publicly reachable websites can be crawled.']);
            }
        }
    }

    private function canonicalCrawlUrl(string $origin, string $path): string
    {
        $path = preg_replace('/[?#].*$/', '', $path) ?: '/';
        $path = '/'.ltrim($path, '/');

        return $origin.($path === '/' ? '/' : rtrim($path, '/'));
    }

    private function resolveCrawlUrl(string $href, string $currentUrl, string $origin): ?string
    {
        if ($href === '' || str_starts_with($href, '#') || preg_match('/^(mailto|tel|javascript|data):/i', $href)) {
            return null;
        }
        if (str_starts_with($href, '//')) {
            $href = parse_url($origin, PHP_URL_SCHEME).':'.$href;
        } elseif (! preg_match('/^https?:\/\//i', $href)) {
            $basePath = parse_url($currentUrl, PHP_URL_PATH) ?: '/';
            $href = $origin.(str_starts_with($href, '/') ? $href : rtrim(dirname($basePath), '/').'/'.$href);
        }

        $parts = parse_url($href);
        if (! is_array($parts) || strtolower(($parts['host'] ?? '')) !== strtolower((string) parse_url($origin, PHP_URL_HOST))
            || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }
        $scheme = strtolower($parts['scheme'] ?? '');
        if ($scheme !== strtolower((string) parse_url($origin, PHP_URL_SCHEME))) {
            return null;
        }

        $path = $parts['path'] ?? '/';
        if (preg_match('/\.(?!html?$|php$)[a-z0-9]{1,8}$/i', $path)) {
            return null;
        }

        return $this->canonicalCrawlUrl($origin, $path);
    }

    private function base64(string $task, string $content): string
    {
        if ($task === 'image_to_base64') {
            if (! preg_match('/^data:image\/[a-zA-Z0-9.+-]+;base64,/', $content, $match)) {
                throw ValidationException::withMessages(['content' => 'Paste a valid image data URI beginning with data:image/...;base64,.']);
            }

            return substr($content, strlen($match[0]));
        }
        if (preg_match('/^data:image\/[a-zA-Z0-9.+-]+;base64,/', $content)) {
            [$prefix, $payload] = explode(',', $content, 2);
        } else {
            $mime = str_starts_with($content, 'iVBORw0KGgo') ? 'image/png'
                : (str_starts_with($content, '/9j/') ? 'image/jpeg'
                    : (str_starts_with($content, 'R0lGOD') ? 'image/gif'
                        : (str_starts_with($content, 'UklGR') ? 'image/webp' : null)));
            if ($mime === null) {
                throw ValidationException::withMessages(['content' => 'Paste an image data URI or raw PNG, JPEG, GIF, or WebP Base64 string.']);
            }
            $payload = $content;
            $prefix = 'data:'.$mime.';base64';
        }
        if (base64_decode($payload, true) === false) {
            throw ValidationException::withMessages(['content' => 'The image data contains invalid Base64 characters.']);
        }

        return str_starts_with($content, 'data:') ? $content : $prefix.','.$payload;
    }

    private function htaccess(array $data): string
    {
        $rules = ['# Generated Apache rules', 'RewriteEngine On'];
        if (! empty($data['force_https'])) {
            $rules = [...$rules, 'RewriteCond %{HTTPS} !=on', 'RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]'];
        }
        if (! empty($data['force_www'])) {
            $rules = [...$rules, 'RewriteCond %{HTTP_HOST} !^www\\. [NC]', 'RewriteRule ^ https://www.%{HTTP_HOST}%{REQUEST_URI} [L,R=301]'];
        }
        if (! empty($data['disable_directory_listing'])) {
            $rules[] = 'Options -Indexes';
        }
        foreach (($data['redirects'] ?? []) as $redirect) {
            if (! is_array($redirect) || ! str_starts_with($redirect['from'] ?? '', '/') || ! str_starts_with($redirect['to'] ?? '', '/')) {
                continue;
            }
            $rules[] = 'Redirect 301 '.preg_replace('/[\r\n\s]/', '', $redirect['from']).' '.preg_replace('/[\r\n\s]/', '', $redirect['to']);
        }
        if (! empty($data['gzip'])) {
            $rules[] = '<IfModule mod_deflate.c>'."\n".'    AddOutputFilterByType DEFLATE text/html text/plain text/css application/javascript application/json'."\n".'</IfModule>';
        }
        if (! empty($data['security_headers'])) {
            $rules[] = '<IfModule mod_headers.c>'."\n".'    Header always set X-Content-Type-Options "nosniff"'."\n".'    Header always set X-Frame-Options "SAMEORIGIN"'."\n".'</IfModule>';
        }

        return implode("\n", $rules)."\n";
    }

    private function robots(array $data): string
    {
        $lines = ['User-agent: *'];
        if (! empty($data['allow_all'])) {
            $lines[] = 'Allow: /';
        }
        foreach (['allow' => 'Allow', 'disallow' => 'Disallow'] as $key => $directive) {
            foreach (($data[$key] ?? []) as $path) {
                if (is_string($path) && str_starts_with($path, '/') && ! preg_match('/[\r\n]/', $path)) {
                    $lines[] = $directive.': '.$path;
                }
            }
        }
        if (! empty($data['sitemap']) && filter_var($data['sitemap'], FILTER_VALIDATE_URL)) {
            $lines[] = 'Sitemap: '.$data['sitemap'];
        }

        return implode("\n", $lines)."\n";
    }

    private function migration(array $data): string
    {
        $table = $this->identifier($data['table'] ?? '', 'table');
        $columns = [];
        foreach (($data['fields'] ?? []) as $field) {
            if (! is_array($field)) {
                continue;
            }
            $name = $this->identifier($field['name'] ?? '', 'column');
            $type = $field['type'] ?? 'string';
            if (! in_array($type, ['string', 'text', 'integer', 'bigInteger', 'boolean', 'date', 'dateTime', 'timestamp', 'json', 'decimal'], true)) {
                $type = 'string';
            }
            $definition = '$table->'.$type."('".$name."')";
            if ($type === 'decimal') {
                $definition = '$table->decimal(\''.$name.'\', '.(int) ($field['precision'] ?? 8).', '.(int) ($field['scale'] ?? 2).')';
            }
            if (! empty($field['nullable'])) {
                $definition .= '->nullable()';
            }
            $columns[] = '            '.$definition.';';
        }
        $body = implode("\n", $columns);

        return "<?php\n\nuse Illuminate\\Database\\Migrations\\Migration;\nuse Illuminate\\Database\\Schema\\Blueprint;\nuse Illuminate\\Support\\Facades\\Schema;\n\nreturn new class extends Migration\n{\n    public function up(): void\n    {\n        Schema::create('{$table}', function (Blueprint \$table): void {\n            \$table->id();\n{$body}\n            \$table->timestamps();\n        });\n    }\n\n    public function down(): void\n    {\n        Schema::dropIfExists('{$table}');\n    }\n};\n";
    }

    private function model(array $data): string
    {
        $model = Str::studly($this->identifier($data['model'] ?? '', 'model'));
        $table = isset($data['table']) ? $this->identifier($data['table'], 'table') : '';
        $fillable = array_filter($data['fillable'] ?? [], fn ($value) => is_string($value) && preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $value));
        $casts = is_array($data['casts'] ?? null) ? $data['casts'] : [];
        $out = "<?php\n\nnamespace App\\Models;\n\nuse Illuminate\\Database\\Eloquent\\Model;\n\nclass {$model} extends Model\n{\n";
        if ($table !== '') {
            $out .= "    protected \$table = '{$table}';\n\n";
        }
        if ($fillable !== []) {
            $out .= '    protected $fillable = '.var_export(array_values($fillable), true).";\n\n";
        }
        if ($casts !== []) {
            $out .= "    protected function casts(): array\n    {\n        return ".var_export($casts, true).";\n    }\n";
        }

        return $out."}\n";
    }

    private function seeder(array $data): string
    {
        $class = Str::studly($this->identifier($data['class'] ?? 'ExampleSeeder', 'seeder class'));
        $model = isset($data['model']) ? Str::studly($this->identifier($data['model'], 'model')) : null;
        $rows = is_array($data['rows'] ?? null) ? $data['rows'] : [];
        $export = var_export($rows, true);

        return "<?php\n\nnamespace Database\\Seeders;\n\nuse Illuminate\\Database\\Seeder;\n".($model ? "use App\\Models\\{$model};\n" : "use Illuminate\\Support\\Facades\\DB;\n")."\nclass {$class} extends Seeder\n{\n    public function run(): void\n    {\n".($model ? "        {$model}::insert(".$export.");\n" : "        DB::table('".$this->identifier($data['table'] ?? 'items', 'table')."')->insert(".$export.");\n")."    }\n}\n";
    }

    private function validation(array $data): string
    {
        $rules = is_array($data['rules'] ?? null) ? $data['rules'] : [];
        foreach ($rules as $field => $list) {
            if (! preg_match('/^[A-Za-z_*][A-Za-z0-9_.*-]*$/', (string) $field) || ! is_array($list)) {
                continue;
            }
            $rules[$field] = array_values(array_filter($list, fn ($rule) => is_string($rule) && ! preg_match('/[\r\n]/', $rule)));
        }

        return "<?php\n\nreturn ".var_export($rules, true).";\n";
    }

    private function curl(string $content): string
    {
        if (! preg_match('/curl\s+(.*)/is', trim($content), $match)) {
            throw ValidationException::withMessages(['content' => 'Paste a cURL command beginning with curl.']);
        }
        preg_match_all("/(?:-X|--request)\\s+['\"]?([A-Z]+)|-H\\s+['\"]([^'\"]+)['\"]|--header\\s+['\"]([^'\"]+)['\"]|-d\\s+['\"]([^'\"]*)['\"]|--data(?:-raw)?\\s+['\"]([^'\"]*)['\"]|['\"](https?:\\/\\/[^'\"]+)['\"]|(https?:\\/\\/[^\\s]+)/", $match[1], $parts, PREG_SET_ORDER);
        $method = 'GET';
        $explicitMethod = false;
        $url = '';
        $headers = [];
        $body = null;
        foreach ($parts as $part) {
            if (! empty($part[1])) {
                $method = $part[1];
                $explicitMethod = true;
            } if (! empty($part[2]) || ! empty($part[3])) {
                $headers[] = $part[2] ?: $part[3];
            } if (! empty($part[4]) || ! empty($part[5])) {
                $body = $part[4] ?: $part[5];
            } if (! empty($part[6]) || ! empty($part[7])) {
                $url = $part[6] ?: $part[7];
            }
        }
        if ($body !== null && ! $explicitMethod) {
            $method = 'POST';
        }
        if ($url === '') {
            throw ValidationException::withMessages(['content' => 'Could not find the request URL.']);
        }
        $headerMap = [];
        foreach ($headers as $header) {
            [$key, $value] = array_pad(explode(':', $header, 2), 2, '');
            if (trim($key) !== '') {
                $headerMap[trim($key)] = trim($value);
            }
        }
        $headerJson = json_encode($headerMap, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        $urlJson = json_encode($url, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        $methodJson = json_encode($method);
        $bodyJson = json_encode($body, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        $headerLines = array_map(fn ($header) => '            '.var_export($header, true), $headers);
        $pythonHeaders = json_encode($headerMap, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $pythonBody = $body === null ? 'None' : var_export($body, true);

        return "PHP cURL\n\$ch = curl_init(".var_export($url, true).");\ncurl_setopt_array(\$ch, [\n    CURLOPT_RETURNTRANSFER => true,\n    CURLOPT_CUSTOMREQUEST => ".var_export($method, true).",\n    CURLOPT_HTTPHEADER => [\n".implode(",\n", $headerLines)."\n    ],\n".($body !== null ? '    CURLOPT_POSTFIELDS => '.var_export($body, true).",\n" : '')."]);\n\$response = curl_exec(\$ch);\ncurl_close(\$ch);\necho \$response;\n\nPython requests\nimport requests\nresponse = requests.request(".$methodJson.', '.$urlJson.', headers='.$pythonHeaders.', data='.$pythonBody.")\nprint(response.text)\n\nJavaScript fetch\nfetch(".$urlJson.", {\n  method: ".$methodJson.",\n  headers: ".$headerJson.",\n".($body !== null ? '  body: '.$bodyJson.",\n" : '')."})\n  .then(response => response.text())\n  .then(console.log);\n";
    }

    private function identifier(string $value, string $label): string
    {
        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $value)) {
            throw ValidationException::withMessages(['content' => 'Enter a valid '.$label.' name.']);
        }

        return $value;
    }
}
