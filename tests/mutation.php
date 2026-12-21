<?php

declare(strict_types=1);

/*
 * `composer test:mutation`: Pest mutation testing of the grading evaluator, with a score floor.
 *
 * Pest starts each mutant with the path it was started with. Windows cannot execute
 * "vendor/bin/pest", so every mutant "failed" and the score was a false 100%. Use native separators.
 */

$pest = implode(DIRECTORY_SEPARATOR, ['vendor', 'bin', 'pest']);

$process = proc_open(
    [
        PHP_BINARY, $pest, 'tests/Unit/Domain/Assessment',
        '--mutate', '--everything', '--covered-only', '--parallel', '--min=95',
        '--path=app/Domain/Assessment/Grading',
    ],
    [STDIN, STDOUT, STDERR],
    $pipes,
    dirname(__DIR__),
    [...getenv(), 'XDEBUG_MODE' => 'coverage', 'PAO_DISABLE' => '1'],
);

exit(is_resource($process) ? proc_close($process) : 1);
