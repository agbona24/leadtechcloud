<?php

namespace App\ResellersPanel;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class HttpApi implements Api
{
    /** Results fetched during this page request, including those the API says not to cache. */
    private array $memo = [];

    public function __construct(
        private string $url,
        private string $storeName,
        private string $password,
        private int $timeout = 20,
    ) {}

    public function many(array $commands): array
    {
        $results = $missing = [];

        foreach ($commands as $key => $command) {
            $hash = $this->hash($command);
            $results[$key] = $this->memo[$hash] ?? Cache::get($hash);

            if ($results[$key] === null) {
                $missing[] = $key;
            }
        }

        if ($missing === []) {
            return $results;
        }

        $batch = [];
        foreach ($missing as $i => $key) {
            [$section, $name] = $commands[$key];
            $batch[$i + 1] = ['section' => $section, 'command' => $name] + ($commands[$key][2] ?? []);
        }

        $response = $this->send(['commands' => $batch]);

        foreach ($missing as $i => $key) {
            $first = $response[array_key_first($response)];
            // A rejected login comes back as one error rather than one result per command.
            $result = $response[$i + 1] ?? (empty($first['error_code']) ? null : $first);

            if (! is_array($result) || ! isset($result['error_code'])) {
                throw new ApiException('ResellersPanel returned an unexpected response.');
            }

            if ((int) $result['error_code'] === 0) {
                $this->remember($this->hash($commands[$key]), $result);
            }

            $results[$key] = $result;
        }

        return $results;
    }

    public function command(string $section, string $command, array $parameters = []): array
    {
        // Orders, availability and username checks have no ttl and must never be reused.
        $live = in_array($section, ['order', 'renew', 'validate'], true) || $command === 'check';

        $result = $live
            ? $this->single($section, $command, $parameters)
            : $this->many([[$section, $command, $parameters]])[0];

        if ((int) $result['error_code'] !== 0) {
            throw new ApiException((string) ($result['error_msg'] ?? ''), (int) $result['error_code']);
        }

        return $result;
    }

    private function single(string $section, string $command, array $parameters): array
    {
        $response = $this->send(['section' => $section, 'command' => $command] + $parameters);
        $result = $response[array_key_first($response)] ?? null;

        if (! is_array($result) || ! isset($result['error_code'])) {
            throw new ApiException('ResellersPanel returned an unexpected response.');
        }

        return $result;
    }

    /** POST keeps the reseller password out of URLs and access logs. */
    private function send(array $parameters): array
    {
        try {
            $response = Http::asForm()
                ->timeout($this->timeout)
                ->connectTimeout(8)
                ->post(rtrim($this->url, '/').'/', $parameters + [
                    'auth_username' => $this->storeName,
                    'auth_password' => $this->password,
                    'return_type' => 'serialization',
                ]);
        } catch (ConnectionException) {
            throw new ApiException('Could not connect to ResellersPanel.');
        }

        $data = $response->successful()
            ? @unserialize($response->body(), ['allowed_classes' => false])
            : false;

        if (! is_array($data) || $data === []) {
            throw new ApiException('ResellersPanel returned an unreadable response (HTTP '.$response->status().').');
        }

        return $data;
    }

    private function remember(string $hash, array $result): void
    {
        $this->memo[$hash] = $result;

        // The API terms require caching for the stated ttl, and forbid it when ttl is 0.
        if (($ttl = (int) ($result['ttl'] ?? 0)) > 0) {
            Cache::put($hash, $result, $ttl);
        }
    }

    private function hash(array $command): string
    {
        return 'rsp:'.hash('sha256', $this->storeName.serialize($command));
    }
}
