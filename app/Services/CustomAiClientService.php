<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CustomAiClientService
{
    public function pythonBinary(): string
    {
        $venvPython = base_path('decoder/.venv/bin/python3');
        if (file_exists($venvPython)) {
            return $venvPython;
        }

        return 'python3';
    }

    public function scriptPath(): string
    {
        return base_path('decoder/openai_stream.py');
    }

    public function normalizeEndpoint(string $baseUrl): string
    {
        $url = rtrim(trim($baseUrl), '/');
        if ($url === '') {
            return '';
        }
        if (str_ends_with($url, '/chat/completions')) {
            return $url;
        }

        return $url . '/chat/completions';
    }

    /**
     * Panggil endpoint OpenAI-Compatible milik user secara non-streaming (langsung via HTTP/cURL agar cepat & tanpa overhead subprocess).
     */
    public function chatCompletion(User $user, array $messages, float $temperature = 0.2, int $timeout = 60): ?string
    {
        if (!$user->hasCustomAiConfig()) {
            return null;
        }

        $res = $this->postChatCompletion(
            (string) $user->ai_base_url,
            (string) $user->ai_api_key,
            (string) ($user->ai_model ?: 'gpt-4o-mini'),
            $messages,
            $temperature,
            $timeout
        );

        return $res['ok'] ? ($res['content'] ?? '') : null;
    }

    /**
     * Streaming token demi token dari endpoint OpenAI-Compatible milik user (via Python).
     */
    public function streamChatCompletion(
        User $user,
        array $messages,
        callable $onDelta,
        float $temperature = 0.4,
        int $timeout = 60
    ): array {
        if (!$user->hasCustomAiConfig()) {
            return ['ok' => false, 'content' => '', 'error' => 'Konfigurasi AI pribadi belum tersedia.'];
        }

        return $this->runPython(
            (string) $user->ai_base_url,
            (string) $user->ai_api_key,
            (string) ($user->ai_model ?: 'gpt-4o-mini'),
            $messages,
            true,
            $temperature,
            $timeout,
            $onDelta
        );
    }

    /**
     * Uji koneksi ke endpoint OpenAI-Compatible secara instan via HTTP/cURL.
     */
    public function testConnection(string $baseUrl, string $apiKey, string $model): array
    {
        $res = $this->postChatCompletion(
            $baseUrl,
            $apiKey,
            $model ?: 'gpt-4o-mini',
            [
                ['role' => 'user', 'content' => 'Balas singkat dengan kata: OK'],
            ],
            0.0,
            20
        );

        if ($res['ok']) {
            return [
                'ok'      => true,
                'message' => 'Koneksi berhasil! Endpoint merespons dengan baik.',
                'sample'  => trim((string) ($res['content'] ?? 'OK')),
            ];
        }

        return [
            'ok'      => false,
            'message' => $res['error'] ?? 'Gagal terhubung ke endpoint AI.',
            'sample'  => null,
        ];
    }

    protected function postChatCompletion(
        string $baseUrl,
        string $apiKey,
        string $model,
        array $messages,
        float $temperature,
        int $timeout
    ): array {
        $endpoint = $this->normalizeEndpoint($baseUrl);
        if ($endpoint === '') {
            return ['ok' => false, 'content' => '', 'error' => 'Base URL tidak boleh kosong.'];
        }

        if (function_exists('set_time_limit')) {
            @set_time_limit(max(60, $timeout + 15));
        }

        try {
            $headers = [
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json',
                'User-Agent'   => 'Finansia-AI-Client/1.0',
            ];
            if (trim($apiKey) !== '') {
                $headers['Authorization'] = 'Bearer ' . trim($apiKey);
            }

            $res = Http::withHeaders($headers)
                ->connectTimeout(min(10, $timeout))
                ->timeout($timeout)
                ->post($endpoint, [
                    'model'       => $model,
                    'messages'    => $messages,
                    'temperature' => $temperature,
                    'stream'      => false,
                ]);

            if ($res->successful()) {
                $json = $res->json();
                $content = (string) ($json['choices'][0]['message']['content'] ?? '');
                return ['ok' => true, 'content' => $content, 'error' => null];
            }

            $errMsg = 'HTTP ' . $res->status() . ': ' . mb_substr((string) $res->body(), 0, 300);
            Log::warning('CustomAiClientService HTTP error', ['endpoint' => $endpoint, 'error' => $errMsg]);
            return ['ok' => false, 'content' => '', 'error' => $errMsg];
        } catch (\Throwable $e) {
            Log::warning('CustomAiClientService connection error', ['endpoint' => $endpoint, 'error' => $e->getMessage()]);
            return ['ok' => false, 'content' => '', 'error' => $e->getMessage()];
        }
    }

    protected function runPython(
        string $baseUrl,
        string $apiKey,
        string $model,
        array $messages,
        bool $stream,
        float $temperature,
        int $timeout,
        ?callable $onDelta = null
    ): array {
        $script = $this->scriptPath();
        if (!file_exists($script)) {
            return ['ok' => false, 'content' => '', 'error' => 'Script openai_stream.py tidak ditemukan.'];
        }

        // Pastikan batas eksekusi PHP lebih longgar daripada timeout request Python
        // agar tidak terhenti paksa pada 30 detik default php artisan serve.
        if (function_exists('set_time_limit')) {
            @set_time_limit(max(120, $timeout + 30));
        }

        $payload = json_encode([
            'base_url'    => $baseUrl,
            'api_key'     => $apiKey,
            'model'       => $model,
            'messages'    => $messages,
            'stream'      => $stream,
            'temperature' => $temperature,
            'timeout'     => $timeout,
        ], JSON_UNESCAPED_UNICODE);

        $cmd = escapeshellarg($this->pythonBinary()) . ' ' . escapeshellarg($script);
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = @proc_open($cmd, $descriptors, $pipes, base_path());
        if (!is_resource($process)) {
            return ['ok' => false, 'content' => '', 'error' => 'Gagal menjalankan proses Python.'];
        }

        fwrite($pipes[0], (string) $payload);
        fclose($pipes[0]);

        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $fullContent = '';
        $lastError = null;
        $buffer = '';
        $stderr = '';
        $deadline = microtime(true) + $timeout;
        $timedOut = false;

        $handleLine = function (string $line) use (&$fullContent, &$lastError, $onDelta): void {
            $trimmed = trim($line);
            if ($trimmed === '') {
                return;
            }
            $decoded = json_decode($trimmed, true);
            if (!is_array($decoded)) {
                return;
            }

            $type = $decoded['type'] ?? '';
            if ($type === 'delta') {
                $chunk = (string) ($decoded['content'] ?? '');
                if ($chunk !== '') {
                    $fullContent .= $chunk;
                    if ($onDelta) {
                        $onDelta($chunk);
                    }
                }
            } elseif ($type === 'complete' || $type === 'done') {
                if (isset($decoded['content']) && $decoded['content'] !== '') {
                    $fullContent = (string) $decoded['content'];
                }
            } elseif ($type === 'error') {
                $lastError = (string) ($decoded['message'] ?? 'Unknown AI error');
            }
        };

        while (!feof($pipes[1])) {
            $remaining = $deadline - microtime(true);
            if ($remaining <= 0) {
                $timedOut = true;
                break;
            }

            $read = [$pipes[1], $pipes[2]];
            $write = null;
            $except = null;
            $sec = (int) floor(min(0.25, $remaining));
            $usec = (int) ((min(0.25, $remaining) - $sec) * 1000000);
            $ready = @stream_select($read, $write, $except, $sec, $usec);

            if ($ready === false) {
                break;
            }

            if (in_array($pipes[1], $read, true)) {
                $chunk = fread($pipes[1], 8192);
                if ($chunk !== false && $chunk !== '') {
                    $buffer .= $chunk;
                    while (($pos = strpos($buffer, "\n")) !== false) {
                        $line = substr($buffer, 0, $pos);
                        $buffer = substr($buffer, $pos + 1);
                        $handleLine($line);
                    }
                }
            }

            if (in_array($pipes[2], $read, true)) {
                $errChunk = fread($pipes[2], 4096);
                if ($errChunk !== false && $errChunk !== '') {
                    $stderr .= $errChunk;
                }
            }
        }

        if ($buffer !== '') {
            $handleLine($buffer);
        }

        if ($timedOut) {
            @proc_terminate($process);
            @fclose($pipes[1]);
            @fclose($pipes[2]);
            @proc_close($process);
            $msg = "Timeout setelah {$timeout} detik menunggu respons endpoint AI.";
            Log::warning('CustomAiClientService timeout', ['timeout' => $timeout]);
            return ['ok' => false, 'content' => $fullContent, 'error' => $msg];
        }

        $stderr .= (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($process);

        if ($exitCode !== 0 || $lastError !== null) {
            $errMsg = $lastError ?: trim((string) $stderr) ?: 'Proses Python berakhir dengan error.';
            Log::warning('CustomAiClientService failed', ['error' => $errMsg, 'exit_code' => $exitCode]);
            return ['ok' => false, 'content' => $fullContent, 'error' => $errMsg];
        }

        return ['ok' => true, 'content' => $fullContent, 'error' => null];
    }
}
