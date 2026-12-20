<?php

declare(strict_types=1);

namespace App\Support\Logging;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;
use Stringable;
use Throwable;

/**
 * Central log redaction (children's data, Kenya DPA 2019). Fails closed:
 * unknown objects are never serialised, exceptions keep their location but
 * not their data-bearing parts, and sensitive keys and value patterns are masked.
 */
final class RedactSensitiveData implements ProcessorInterface
{
    public const MASK = '[redacted]';

    private const MAX_DEPTH = 6;

    /** Normalised key fragments (lowercase, letters and digits only) that mark a value as sensitive. */
    private const SENSITIVE_KEY_FRAGMENTS = [
        'password', 'passwd', 'secret', 'token', 'authorization', 'apikey', 'cookie', 'passkey', 'credential',
        'phone', 'msisdn', 'mobile', 'email',
        'firstname', 'lastname', 'middlename', 'fullname', 'dateofbirth',
        'idnumber', 'nationalid', 'specialneeds', 'birthcert', 'assessmentno', 'guardianname', 'tscno', 'billref', 'accountreference',
    ];

    /** Short keys that are only sensitive when they are the whole key (avoids matching "shipping"). */
    private const SENSITIVE_EXACT_KEYS = ['pin', 'otp', 'upi', 'dob'];

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: $this->redactString($record->message),
            context: $this->redactArray($record->context),
            extra: $this->redactArray($record->extra),
        );
    }

    public function redactString(string $value): string
    {
        $patterns = [
            // Bearer and Sanctum-style tokens first, so their digits are not read as phone numbers.
            '/Bearer\s+[A-Za-z0-9\-._~+\/]+=*/i' => 'Bearer '.self::MASK,
            '/\b\d+\|[A-Za-z0-9]{20,}\b/' => self::MASK,
            '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i' => self::MASK,
            '/(?<![\w])(?:\+?254|0)[\s-]?[17]\d{2}[\s-]?\d{3}[\s-]?\d{3}(?!\d)/' => self::MASK,
        ];

        return (string) preg_replace(array_keys($patterns), array_values($patterns), $value);
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public function redactArray(array $data, int $depth = 0): array
    {
        if ($depth >= self::MAX_DEPTH) {
            return ['[truncated]'];
        }

        $clean = [];
        foreach ($data as $key => $value) {
            $clean[$key] = $this->isSensitiveKey($key) ? self::MASK : $this->redactValue($value, $depth);
        }

        return $clean;
    }

    private function redactValue(mixed $value, int $depth): mixed
    {
        return match (true) {
            is_string($value) => $this->redactString($value),
            is_array($value) => $this->redactArray($value, $depth + 1),
            $value instanceof Throwable => $this->describeThrowable($value, $depth),
            $value instanceof Stringable => $this->redactString((string) $value),
            is_object($value) => '[object '.$value::class.']',
            is_resource($value) => '[resource]',
            default => $value,
        };
    }

    private function isSensitiveKey(int|string $key): bool
    {
        if (is_int($key)) {
            return false;
        }

        $normalised = strtolower((string) preg_replace('/[^a-z0-9]/i', '', $key));

        if (in_array($normalised, self::SENSITIVE_EXACT_KEYS, true)) {
            return true;
        }

        foreach (self::SENSITIVE_KEY_FRAGMENTS as $fragment) {
            if (str_contains($normalised, $fragment)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Exception messages can carry data (a QueryException message includes bound values),
     * so keep the class and location and redact the message.
     *
     * @return array<string, mixed>
     */
    private function describeThrowable(Throwable $throwable, int $depth): array
    {
        $frames = [];
        foreach (array_slice($throwable->getTrace(), 0, 15) as $frame) {
            $frames[] = ($frame['file'] ?? '[internal]').':'.($frame['line'] ?? '?');
        }

        $previous = $throwable->getPrevious();

        return [
            'class' => $throwable::class,
            'message' => $this->redactString($throwable->getMessage()),
            'code' => $throwable->getCode(),
            'file' => $throwable->getFile(),
            'line' => $throwable->getLine(),
            'trace' => $frames,
            'previous' => $previous !== null && $depth < self::MAX_DEPTH ? $this->describeThrowable($previous, $depth + 1) : null,
        ];
    }
}
