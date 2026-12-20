<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Curriculum\Actions\LoadCatalogue;
use Illuminate\Console\Command;
use RuntimeException;

final class LoadCurriculum extends Command
{
    protected $signature = 'curriculum:load';

    protected $description = 'Load the curriculum catalogue from docs/reference/kicd, with stubs where nothing is supplied';

    public function handle(LoadCatalogue $load): int
    {
        try {
            $result = $load->handle();
        } catch (RuntimeException $e) {
            $this->error($e->getMessage().' Nothing was changed.');

            return self::FAILURE;
        }

        $this->info("Loaded {$result['subjects']} subjects from {$result['files']} files.");
        if ($result['stubs'] !== []) {
            $this->warn('STUB content, not real curriculum, for: '.implode(', ', $result['stubs']));
        }

        return self::SUCCESS;
    }
}
