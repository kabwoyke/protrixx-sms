<?php

declare(strict_types=1);

namespace App\Domain\Reports\Actions;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Classes\Models\Level;
use App\Domain\Reports\Analytics;
use App\Domain\School\Models\Term;
use Illuminate\Support\Facades\Gate;

/** The mean marks on screen, as rows for a CSV. No learner is named. Recorded. */
final class ExportAnalytics
{
    public function __construct(private readonly Analytics $analytics, private readonly RecordAudit $audit) {}

    /** @return list<list<string>> the header row first */
    public function handle(Level $level, Term $term): array
    {
        Gate::authorize(PermissionCatalogue::ANALYTICS_VIEW);
        $view = $this->analytics->for($level, $term);

        $rows = [[__('ui.analytics.breakdown'), __('ui.analytics.group'), __('ui.analytics.mean'), __('ui.analytics.count')]];
        foreach (['subjects', 'classes', 'genders', 'teachers', 'trend'] as $part) {
            foreach ($view[$part] as $row) {
                $rows[] = [__('ui.analytics.parts.'.$part), $row['label'], $row['mean'], (string) $row['count']];
            }
        }

        $this->audit->handle('analytics.exported', null, null, ['level' => $level->code, 'term' => $term->number]);

        return $rows;
    }
}
