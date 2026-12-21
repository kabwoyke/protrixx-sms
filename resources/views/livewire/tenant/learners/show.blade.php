<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold">{{ $learner->fullName() }}</h1>
            <p class="text-muted">{{ __('ui.learners.admission_no') }} {{ $learner->admission_no }} · <x-ui.badge variant="neutral">{{ __('ui.learners.status.'.$learner->status) }}</x-ui.badge></p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('learners.index') }}" wire:navigate class="inline-flex min-h-11 items-center px-3 font-semibold text-primary-700 underline">{{ __('ui.learners.back') }}</a>
            @can('reports:manage')
                @foreach (['transcript', 'transfer', 'leaving'] as $kind)
                    @if (! $learner->processing_restricted_at && ($kind === 'transcript' || $learner->status !== 'active'))
                        <a href="{{ route('learners.document-pdf', [$learner, $kind]) }}" class="inline-flex min-h-11 items-center rounded-lg border border-edge px-4 font-semibold">{{ __('ui.documents.'.$kind) }}</a>
                    @endif
                @endforeach
            @endcan
            @if ($canManage && $learner->status === 'active')
                <a href="{{ route('learners.id-card', $learner) }}" class="inline-flex min-h-11 items-center rounded-lg border border-edge px-4 font-semibold">{{ __('ui.learners.id_card') }}</a>
            @endif
            @if ($canManage)
                <a href="{{ route('learners.edit', $learner) }}" wire:navigate class="inline-flex min-h-11 items-center rounded-lg border border-edge px-4 font-semibold">{{ __('ui.learners.edit') }}</a>
            @endif
        </div>
    </div>

    <x-ui.card>
        <dl class="grid gap-3 sm:grid-cols-3">
            @foreach ([
                'gender' => __('ui.learners.genders.'.$learner->gender),
                'date_of_birth' => $learner->date_of_birth->format('d M Y'),
                'county' => $learner->county,
                'upi' => $learner->upi,
                'knec_assessment_no' => $learner->knec_assessment_no,
                'birth_certificate_no' => $learner->birth_certificate_no,
                'previous_school' => $learner->previous_school,
                'admitted_on' => $learner->admitted_on?->format('d M Y'),
            ] as $key => $value)
                <div>
                    <dt class="text-sm text-muted">{{ __('ui.learners.'.$key) }}</dt>
                    <dd class="font-medium">{{ $value ?: '—' }}</dd>
                </div>
            @endforeach
            <div class="sm:col-span-3">
                <dt class="text-sm text-muted">{{ __('ui.learners.special_needs') }}</dt>
                <dd class="font-medium">{{ collect($learner->special_needs ?? [])->map(fn ($n) => __('ui.learners.needs.'.$n))->join(', ') ?: '—' }}</dd>
            </div>
        </dl>
    </x-ui.card>

    <livewire:tenant.learners.lifecycle :learner-id="$learner->id" :key="'lifecycle-'.$learner->id" />

    <section class="space-y-3" aria-labelledby="guardians-h">
        <div class="flex items-center justify-between gap-3">
            <h2 id="guardians-h" class="text-lg font-semibold">{{ __('ui.learners.guardians') }}</h2>
            @if ($canGuardians)
                <x-ui.button variant="secondary" wire:click="newGuardian">{{ __('ui.learners.add_guardian') }}</x-ui.button>
            @endif
        </div>

        @forelse ($learner->guardianLinks as $link)
            <x-ui.card wire:key="link-{{ $link->id }}" class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="font-semibold">{{ $link->guardian->name }} <span class="font-normal text-muted">({{ __('ui.learners.relationships.'.$link->relationship) }})</span></p>
                    <p class="text-sm text-muted">{{ $link->guardian->phone ?? '—' }}
                        @if ($link->is_primary_payer) · <x-ui.badge variant="neutral">{{ __('ui.learners.primary_payer') }}</x-ui.badge> @endif
                        @if ($link->is_emergency_contact) · <x-ui.badge variant="neutral">{{ __('ui.learners.emergency') }}</x-ui.badge> @endif
                    </p>
                </div>
                @if ($canGuardians)
                    <div class="flex gap-2">
                        <x-ui.button variant="secondary" wire:click="editGuardian('{{ $link->id }}')">{{ __('ui.learners.edit') }}</x-ui.button>
                        <x-ui.button variant="secondary" wire:click="removeGuardian('{{ $link->id }}')" wire:confirm="{{ __('ui.learners.confirm_unlink') }}">{{ __('ui.learners.remove') }}</x-ui.button>
                    </div>
                @endif
            </x-ui.card>
        @empty
            <x-ui.card>{{ __('ui.learners.no_guardians') }}</x-ui.card>
        @endforelse

        @if ($showGuardianForm)
            <x-ui.card>
                <form wire:submit="saveGuardian" class="grid gap-4 sm:grid-cols-2" novalidate>
                    <x-ui.field name="g_name" :label="__('ui.learners.guardian_name')" wire:model="g_name" :error="$errors->first('name')" />
                    <x-ui.field name="g_phone" type="tel" :label="__('ui.learners.phone')" :hint="__('ui.learners.phone_hint')" wire:model="g_phone" :error="$errors->first('phone')" />
                    <x-ui.field name="g_email" type="email" :label="__('ui.learners.email')" wire:model="g_email" :error="$errors->first('email')" />
                    <div>
                        <label for="g_relationship" class="block text-sm font-semibold">{{ __('ui.learners.relationship') }}</label>
                        <select id="g_relationship" wire:model="g_relationship" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                            @foreach ($relationships as $r)
                                <option value="{{ $r }}">{{ __('ui.learners.relationships.'.$r) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="g_language" class="block text-sm font-semibold">{{ __('ui.learners.language') }}</label>
                        <select id="g_language" wire:model="g_language" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                            @foreach ($languages as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex flex-col justify-end gap-2">
                        <label class="flex items-center gap-3"><input type="checkbox" wire:model="g_payer" class="size-5 rounded border-edge accent-primary-700"> {{ __('ui.learners.primary_payer') }}</label>
                        <label class="flex items-center gap-3"><input type="checkbox" wire:model="g_emergency" class="size-5 rounded border-edge accent-primary-700"> {{ __('ui.learners.emergency') }}</label>
                    </div>
                    <div class="flex gap-3 sm:col-span-2">
                        <x-ui.button type="submit">{{ __('ui.save') }}</x-ui.button>
                        <x-ui.button type="button" variant="secondary" wire:click="cancelGuardian">{{ __('ui.cancel') }}</x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif
    </section>

    <livewire:tenant.learners.subject-choice :learner-id="$learner->id" :key="'subjects-'.$learner->id" />

    <livewire:tenant.learners.photo-consent :learner-id="$learner->id" :key="'consent-'.$learner->id" />

    <section class="space-y-3" aria-labelledby="docs-h">
        <h2 id="docs-h" class="text-lg font-semibold">{{ __('ui.learners.documents') }}</h2>
        @forelse ($learner->documents as $document)
            <x-ui.card wire:key="doc-{{ $document->id }}" class="flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('learners.documents.show', [$learner, $document]) }}" class="font-semibold text-primary-700 underline">{{ $document->original_name }}</a>
                <span class="text-sm text-muted">{{ __('ui.learners.document_types.'.$document->type) }} · {{ number_format($document->size / 1024) }} KB</span>
                @if ($canManage)
                    <x-ui.button variant="secondary" wire:click="deleteDocument('{{ $document->id }}')" wire:confirm="{{ __('ui.learners.confirm_delete_document') }}">{{ __('ui.learners.remove') }}</x-ui.button>
                @endif
            </x-ui.card>
        @empty
            <x-ui.card>{{ __('ui.learners.no_documents') }}</x-ui.card>
        @endforelse

        @if ($canManage)
            <x-ui.card>
                <form wire:submit="uploadDocument" class="flex flex-wrap items-end gap-3">
                    <div>
                        <label for="docType" class="block text-sm font-semibold">{{ __('ui.learners.document_type') }}</label>
                        <select id="docType" wire:model="docType" class="mt-1.5 block rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                            @foreach ($documentTypes as $type)
                                <option value="{{ $type }}">{{ __('ui.learners.document_types.'.$type) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="upload" class="block text-sm font-semibold">{{ __('ui.learners.file') }}</label>
                        <input id="upload" type="file" wire:model="upload" accept=".pdf,.jpg,.jpeg,.png" class="mt-1.5 block">
                        @error('upload') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                        @error('file') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                    </div>
                    <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="upload,uploadDocument">{{ __('ui.learners.upload') }}</x-ui.button>
                </form>
            </x-ui.card>
        @endif
    </section>

    @if ($archive !== [])
        <section class="space-y-3" aria-labelledby="archive-h">
            <h2 id="archive-h" class="text-lg font-semibold">{{ __('ui.archive.on_record') }}</h2>
            <x-ui.card class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left">
                            <th class="py-1 pr-2">{{ __('ui.archive.exam') }}</th>
                            <th class="py-1 pr-2">{{ __('ui.exams.subject') }}</th>
                            <th class="py-1 pr-2">{{ __('ui.archive.mark') }}</th>
                            <th class="py-1">{{ __('ui.archive.grade') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($archive as $line)
                            <tr class="border-t border-edge-subtle">
                                <th scope="row" class="py-1 pr-2 text-left font-medium">{{ __('ui.archive.types.'.$line['exam']) }} {{ $line['level'] }} · {{ $line['year'] }}@if ($line['term']) · {{ __('ui.assessments.term_number', ['number' => $line['term']]) }}@endif</th>
                                <td class="py-1 pr-2">{{ $line['subject'] }}</td>
                                <td class="py-1 pr-2">{{ $line['score'] }}@if ($line['out_of']) / {{ $line['out_of'] }}@endif</td>
                                <td class="py-1">{{ $line['grade'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-ui.card>
        </section>
    @endif

    @if ($canMedical)
        <section class="space-y-3" aria-labelledby="med-h">
            <h2 id="med-h" class="text-lg font-semibold">{{ __('ui.learners.medical') }}</h2>
            <x-ui.card class="space-y-3">
                @if ($medicalRevealed)
                    <form wire:submit="saveMedical" class="space-y-3">
                        <label for="medicalDraft" class="block text-sm font-semibold">{{ __('ui.learners.medical_alerts') }}</label>
                        <textarea id="medicalDraft" wire:model="medicalDraft" rows="4" class="block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5"></textarea>
                        @error('alerts') <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                        <div class="flex gap-3">
                            <x-ui.button type="submit">{{ __('ui.save') }}</x-ui.button>
                            <x-ui.button type="button" variant="secondary" wire:click="hideMedical">{{ __('ui.learners.hide') }}</x-ui.button>
                        </div>
                    </form>
                @else
                    <p class="text-sm text-muted">{{ __('ui.learners.medical_logged') }}</p>
                    <x-ui.button variant="secondary" wire:click="revealMedical">{{ __('ui.learners.reveal_medical') }}</x-ui.button>
                @endif
            </x-ui.card>
        </section>
    @endif
</div>
