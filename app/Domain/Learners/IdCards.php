<?php

declare(strict_types=1);

namespace App\Domain\Learners;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Classes\Models\Enrolment;
use App\Domain\Learners\Models\Learner;
use App\Domain\Platform\Models\Tenant;
use App\Domain\School\LogoDataUri;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * What goes on learner ID cards. A card carries as little as identifies the learner: name,
 * admission number, class and, only with open photo consent, the photo. The QR code is just the
 * address of the record, which still asks whoever scans it to sign in.
 */
final class IdCards
{
    public function __construct(
        private readonly LearnerPhoto $photos,
        private readonly LogoDataUri $logos,
        private readonly RecordAudit $audit,
    ) {}

    /**
     * @param  Collection<int, Learner>  $learners
     * @return array{school: Tenant, logo: string|null, cards: list<array{name: string, admissionNo: string, class: string|null, photo: string|null, qr: string}>}
     */
    public function data(Collection $learners): array
    {
        $school = Tenant::current();
        $classes = Enrolment::query()->with(['classGroup.level', 'classGroup.stream'])
            ->whereIn('learner_id', $learners->pluck('id'))->where('status', 'active')->get()->keyBy('learner_id');
        $writer = new Writer(new ImageRenderer(new RendererStyle(128, 0), new SvgImageBackEnd));

        $cards = $learners->map(function (Learner $learner) use ($classes, $writer): array {
            $path = $this->photos->path($learner);

            return [
                'name' => $learner->fullName(),
                'admissionNo' => $learner->admission_no,
                'class' => $classes->get($learner->id)?->classGroup->displayName(),
                'photo' => $path === null ? null : 'data:image/jpeg;base64,'.base64_encode((string) Storage::disk('local')->get($path)),
                'qr' => 'data:image/svg+xml;base64,'.base64_encode($writer->writeString(route('learners.show', $learner))),
            ];
        })->all();

        foreach ($learners as $learner) {
            $this->audit->handle('learner.id_card_generated', $learner);
        }

        return ['school' => $school, 'logo' => $this->logos->for($school), 'cards' => array_values($cards)];
    }
}
