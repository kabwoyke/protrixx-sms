<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Access\PermissionCatalogue;
use App\Domain\Audit\Actions\QueryAuditLog;
use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Audit\Models\AuditLog;
use App\Support\Time\Clock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditExportController extends Controller
{
    /** Streams the filtered trail as CSV. The export itself is recorded in the trail. */
    public function __invoke(Request $request, QueryAuditLog $query, RecordAudit $audit): StreamedResponse
    {
        abort_unless(Gate::allows(PermissionCatalogue::AUDIT_EXPORT), 403);

        $filters = ['action' => $request->string('action')->toString(), 'from' => $request->string('from')->toString(), 'to' => $request->string('to')->toString()];
        $audit->handle('audit.exported', after: array_filter($filters));

        return response()->streamDownload(function () use ($query, $filters): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fputcsv($out, ['time', 'actor_type', 'actor_id', 'impersonator_id', 'action', 'entity_type', 'entity_id', 'ip', 'request_id', 'before', 'after'], escape: '\\');

            $query->handle($filters['action'], $filters['from'], $filters['to'])->lazyById(500, 'id')->each(function (AuditLog $row) use ($out): void {
                fputcsv($out, [
                    Clock::display($row->created_at)->format('Y-m-d H:i:s'),
                    $row->actor_type, $row->actor_id, $row->impersonator_id, $this->safe($row->action),
                    $row->entity_type, $row->entity_id, $row->ip, $row->request_id,
                    $row->before === null ? '' : json_encode($row->before), $row->after === null ? '' : json_encode($row->after),
                ], escape: '\\');
            });

            fclose($out);
        }, 'audit-log-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Stops a spreadsheet reading a cell as a formula. */
    private function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
