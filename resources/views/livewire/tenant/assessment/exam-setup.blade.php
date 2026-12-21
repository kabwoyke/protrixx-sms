<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="space-y-1">
        <a href="{{ route('exams.index') }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.exams.back') }}</a>
        <h1 class="text-2xl font-bold">{{ $exam->name }}</h1>
        <p class="text-muted">{{ __('ui.exams.kinds.'.$exam->kind->value) }} · {{ __('ui.exams.term_form', ['form' => $exam->level->name, 'term' => $exam->term->number, 'year' => $exam->term->academicYear->year]) }}</p>
    </div>

    @if (session('status'))
        <p role="status" class="rounded-lg border border-edge bg-surface-raised px-4 py-3">{{ session('status') }}</p>
    @endif

    @if ($errors->any())
        <ul role="alert" class="list-disc pl-5 font-semibold text-danger">
            @foreach ($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif

    @if ($combined)
        <x-ui.card>
            <form wire:submit="saveComponents" class="space-y-3" novalidate>
                <p class="font-semibold">{{ __('ui.exams.components') }}</p>
                <p class="text-sm text-muted">{{ __('ui.exams.components_help') }}</p>
                @foreach ($candidates as $candidate)
                    <x-ui.field wire:key="component-{{ $candidate->id }}" name="percents.{{ $candidate->id }}" inputmode="decimal" :label="$candidate->name.' ('.__('ui.assessments.term_number', ['number' => $candidate->term->number]).')'" wire:model="percents.{{ $candidate->id }}" />
                @endforeach
                <x-ui.button type="submit">{{ __('ui.exams.save_components') }}</x-ui.button>
            </form>
        </x-ui.card>
    @else
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm">{{ __('ui.exams.sheets', ['count' => $sheets]) }}</p>
            <x-ui.button type="button" variant="secondary" wire:click="makeSheets">{{ __('ui.exams.make_sheets') }}</x-ui.button>
        </div>

        <ul class="space-y-3">
            @forelse ($subjects as $subject)
                @php($row = $chosen->get($subject->id))
                <li wire:key="subject-{{ $subject->id }}">
                    <x-ui.card class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="font-semibold">{{ $subject->name }}</p>
                                <p class="text-sm text-muted">
                                    @if ($row)
                                        {{ __('ui.exams.included') }} · {{ collect($row->papers)->map(fn ($p) => $p['name'].' /'.$p['out_of'])->implode(', ') }}
                                    @else
                                        {{ __('ui.exams.not_included') }}
                                    @endif
                                    · {{ $subject->exam_role ? __('ui.grading.roles.'.$subject->exam_role) : __('ui.exams.no_role') }}
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <x-ui.button type="button" variant="secondary" wire:click="open('{{ $subject->id }}')">{{ __('ui.exams.setup') }}</x-ui.button>
                                @if ($row)
                                    <x-ui.button type="button" variant="secondary" wire:click="removeSubject('{{ $row->id }}')">{{ __('ui.exams.remove_subject') }}</x-ui.button>
                                @endif
                            </div>
                        </div>

                        @if ($subjectId === $subject->id)
                            <form wire:submit="saveSubject" class="space-y-4" novalidate>
                                <div class="grid gap-4 sm:grid-cols-3">
                                    <div>
                                        <label for="subject_scheme" class="block text-sm font-semibold">{{ __('ui.exams.subject_scheme') }}</label>
                                        <select id="subject_scheme" wire:model="form.grading_scheme_id" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                                            @foreach ($schemes as $option)
                                                <option value="{{ $option->id }}">{{ $option->name }} ({{ __('ui.grading.version', ['number' => $option->version]) }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <label for="method" class="block text-sm font-semibold">{{ __('ui.exams.method') }}</label>
                                        <select id="method" wire:model.live="form.method" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                                            <option value="sum">{{ __('ui.exams.methods.sum') }}</option>
                                            <option value="weighted">{{ __('ui.exams.methods.weighted') }}</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="exam_role" class="block text-sm font-semibold">{{ __('ui.exams.role') }}</label>
                                        <select id="exam_role" wire:model="form.exam_role" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                                            <option value="">{{ __('ui.exams.no_role') }}</option>
                                            @foreach ($roles as $role)
                                                <option value="{{ $role }}">{{ __('ui.grading.roles.'.$role) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                @foreach ($form['papers'] ?? [] as $i => $paper)
                                    <div wire:key="paper-{{ $i }}" class="grid items-end gap-3 sm:grid-cols-4">
                                        <x-ui.field name="form.papers.{{ $i }}.name" :label="__('ui.exams.paper_name')" wire:model="form.papers.{{ $i }}.name" />
                                        <x-ui.field name="form.papers.{{ $i }}.out_of" type="number" :label="__('ui.exams.out_of')" wire:model="form.papers.{{ $i }}.out_of" />
                                        @if (($form['method'] ?? '') === 'weighted')
                                            <x-ui.field name="form.papers.{{ $i }}.weight" inputmode="decimal" :label="__('ui.exams.weight')" wire:model="form.papers.{{ $i }}.weight" />
                                        @endif
                                        @if (count($form['papers']) > 1)
                                            <x-ui.button type="button" variant="secondary" wire:click="removePaper({{ $i }})">{{ __('ui.exams.remove_paper') }}</x-ui.button>
                                        @endif
                                    </div>
                                @endforeach

                                <div class="flex flex-wrap gap-3">
                                    <x-ui.button type="submit">{{ __('ui.exams.save_subject') }}</x-ui.button>
                                    <x-ui.button type="button" variant="secondary" wire:click="addPaper">{{ __('ui.exams.add_paper') }}</x-ui.button>
                                    <x-ui.button type="button" variant="secondary" wire:click="close">{{ __('ui.cancel') }}</x-ui.button>
                                </div>
                            </form>
                        @endif
                    </x-ui.card>
                </li>
            @empty
                <li><x-ui.card>{{ __('ui.exams.no_subjects') }}</x-ui.card></li>
            @endforelse
        </ul>
    @endif

    <x-ui.button type="button" variant="secondary" wire:click="delete" wire:confirm="{{ __('ui.exams.delete_warning') }}">{{ __('ui.exams.delete') }}</x-ui.button>
</div>
