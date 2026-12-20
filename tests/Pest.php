<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Feature tests run against the real MySQL test database (see phpunit.xml),
| never SQLite. Unit tests are framework-free by default.
*/
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
| MySQL adds rows to a FULLTEXT index only on commit, so full-text tests cannot run inside the
| usual rolled-back transaction. They commit, and the next test migrates a clean database.
*/
pest()->extend(TestCase::class)
    ->use(DatabaseMigrations::class)
    ->in('Search');

require_once __DIR__.'/Support/helpers.php';
