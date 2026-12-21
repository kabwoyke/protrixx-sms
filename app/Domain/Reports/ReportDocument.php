<?php

declare(strict_types=1);

namespace App\Domain\Reports;

use App\Domain\Platform\Models\Tenant;
use App\Domain\Reports\Actions\SaveSignOffImages;
use App\Domain\Reports\Models\Report;
use App\Domain\School\LogoDataUri;
use Illuminate\Support\Facades\Storage;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

/**
 * The printed report card: the stored content, the school's letterhead and, once signed, the
 * images it was signed with. Layouts are provisional until real report forms are supplied.
 */
final class ReportDocument
{
    public function __construct(private readonly LogoDataUri $logo) {}

    public function pdf(Report $report): PdfBuilder
    {
        return Pdf::view(...$this->view($report))->format('a4');
    }

    /** @return array{string, array<string, mixed>} view name and data */
    public function view(Report $report): array
    {
        $school = Tenant::current();
        $signed = in_array($report->status, [ReportStatus::Signed, ReportStatus::Published], true);

        return [$report->snapshot['template'] === ReportSnapshots::LEGACY ? 'pdf.report.legacy' : 'pdf.report.cbc', [
            'school' => $school,
            'logo' => $this->logo->for($school),
            'data' => $report->snapshot,
            'signed' => $signed,
            'headRemark' => $signed ? $report->head_remark : null,
            'signedOn' => $signed ? $report->signed_at?->timezone('Africa/Nairobi')->format('d M Y') : null,
            'signature' => $signed ? $this->image($report->signature_path) : null,
            'stamp' => $signed ? $this->image($report->stamp_path) : null,
        ]];
    }

    private function image(?string $path): ?string
    {
        $disk = Storage::disk(SaveSignOffImages::DISK);

        if ($path === null || ! $disk->exists($path)) {
            return null;
        }

        return 'data:'.$disk->mimeType($path).';base64,'.base64_encode((string) $disk->get($path));
    }
}
