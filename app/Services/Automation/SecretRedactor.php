<?php

namespace App\Services\Automation;

/**
 * Masks an action's resolved `{{secret.*}}` values, and the userinfo and query
 * of any URL, in text that is logged or stored with an execution. Error
 * messages from HTTP clients quote the request URL, and an upstream answer
 * may echo the request back, so both can carry a secret into
 * `automation_executions.error` or `automation_actions.last_execution_error`.
 */
final class SecretRedactor
{
    public const string MASK = '[redacted]';

    /** Shorter values would mask ordinary text and are no secret anyway. */
    private const int MIN_SECRET_LENGTH = 4;

    /** @var list<string> */
    private array $needles;

    /** @param  iterable<mixed>  $secrets */
    public function __construct(iterable $secrets = [])
    {
        $needles = [];
        foreach ($secrets as $secret) {
            if (! \is_scalar($secret)) {
                continue;
            }

            $value = (string) $secret;
            if (\strlen($value) < self::MIN_SECRET_LENGTH) {
                continue;
            }

            // Secrets placed in a URL or a form body arrive encoded.
            array_push($needles, $value, rawurlencode($value), urlencode($value));
        }

        $needles = array_values(array_unique($needles));
        // Longest first, so a secret that contains another is masked whole.
        usort($needles, fn (string $a, string $b): int => \strlen($b) <=> \strlen($a));
        $this->needles = $needles;
    }

    /** @param  array<string, mixed>  $context  the template context, whose `secret` key holds the values */
    public static function fromContext(array $context): self
    {
        $secrets = $context['secret'] ?? [];

        return new self(\is_array($secrets) ? $secrets : []);
    }

    public function redact(string $text): string
    {
        if ($this->needles !== []) {
            $text = str_replace($this->needles, self::MASK, $text);
        }

        return preg_replace_callback(
            '#\b(https?://)(?:[^\s/?\#@]*@)?([^\s?\#]*)(\?[^\s\#]*)?#i',
            fn (array $m): string => $m[1].$m[2].(isset($m[3]) && $m[3] !== '' ? '?'.self::MASK : ''),
            $text,
        ) ?? $text;
    }

    /**
     * @template T
     *
     * @param  T  $value
     * @return T
     */
    public function redactValue(mixed $value): mixed
    {
        if (\is_string($value)) {
            return $this->redact($value);
        }

        if (\is_array($value)) {
            return array_map(fn (mixed $item): mixed => $this->redactValue($item), $value);
        }

        return $value;
    }
}
