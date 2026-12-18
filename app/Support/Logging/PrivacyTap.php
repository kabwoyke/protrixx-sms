<?php

declare(strict_types=1);

namespace App\Support\Logging;

use Illuminate\Log\Logger;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\FormattableHandlerInterface;
use Monolog\Logger as MonologLogger;

/**
 * Channel tap: structured JSON output with central redaction. Add to every channel that writes
 * application logs: 'tap' => [PrivacyTap::class].
 */
final class PrivacyTap
{
    public function __invoke(Logger $logger): void
    {
        $monolog = $logger->getLogger();

        if (! $monolog instanceof MonologLogger) {
            return;
        }

        // Logger-level processor, pushed last so it runs first: it sees context and extra
        // before placeholders are substituted into the message.
        $monolog->pushProcessor(new RedactSensitiveData);

        foreach ($monolog->getHandlers() as $handler) {
            if ($handler instanceof FormattableHandlerInterface) {
                $handler->setFormatter(new JsonFormatter(JsonFormatter::BATCH_MODE_NEWLINES, true));
            }
        }
    }
}
