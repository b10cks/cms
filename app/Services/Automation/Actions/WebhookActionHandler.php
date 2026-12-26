<?php

namespace App\Services\Automation\Actions;

use App\Services\Automation\Enums\ActionType;
use App\Services\Automation\SecretRedactor;
use App\Services\Security\Exceptions\UnsafeUrlException;
use App\Services\Security\OutboundUrlGuard;
use Illuminate\Support\Facades\Http;

class WebhookActionHandler extends BaseActionHandler
{
    /** How much of an upstream error body is kept with the execution. */
    private const int MAX_ERROR_BODY_LENGTH = 500;

    public function __construct(
        private readonly OutboundUrlGuard $urlGuard = new OutboundUrlGuard(),
    ) {
        $this->type = ActionType::WEBHOOK;
    }

    public function execute(array $config, array $context = []): mixed
    {
        // Validate AFTER template substitution — the URL may contain {{ }}
        // placeholders that are only resolved here, so the raw config value was
        // never enough to trust.
        $url = $this->replaceVariables($config['url'], $context);
        $method = strtoupper((string) $config['method']);
        $redactor = SecretRedactor::fromContext($context);

        try {
            $safeAddresses = $this->urlGuard->assertSafe($url);
        } catch (UnsafeUrlException $e) {
            $reason = $redactor->redact($e->getMessage());
            \Log::warning('Blocked unsafe webhook URL', ['url' => $redactor->redact($url), 'reason' => $reason]);
            throw new UnsafeUrlException($reason);
        }

        $headers = $this->replaceVariablesInArray($config['headers'] ?? [], $context);
        $parameters = $this->replaceVariablesInArray($config['parameters'] ?? [], $context);
        $timeout = (int) ($config['timeout_seconds'] ?? 15);

        try {
            $response = Http::withHeaders($headers)
                ->timeout($timeout)
                // Do not follow redirects: a 30x to an internal host would
                // bypass the SSRF check performed above.
                ->withoutRedirecting()
                // Connect to the addresses the guard approved rather than
                // resolving the name again. Without this, a zone the attacker
                // controls can answer with a public address for the check and
                // an internal one a moment later.
                ->withOptions([
                    'curl' => [
                        \CURLOPT_RESOLVE => $this->urlGuard->curlResolveFor($url, $safeAddresses),
                    ],
                ])
                ->send($method, $url, [
                    $method === 'GET' ? 'query' : 'json' => $parameters,
                ]);

            if (! $response->successful()) {
                $body = mb_strimwidth($redactor->redact($response->body()), 0, self::MAX_ERROR_BODY_LENGTH, '…');

                throw new \RuntimeException("Webhook request failed with status {$response->status()}: {$body}");
            }

            return $redactor->redactValue([
                'status' => $response->status(),
                'headers' => $response->headers(),
                'body' => $response->json() ?? $response->body(),
            ]);
        } catch (\Exception $e) {
            $error = $redactor->redact($e->getMessage());
            \Log::error('Webhook action failed', [
                'url' => $redactor->redact($url),
                'method' => $method,
                'error' => $error,
            ]);

            // A new exception without the original as `previous`: the chain is
            // what the queue reports, and the original message is unredacted.
            throw new \RuntimeException($error);
        }
    }
}
