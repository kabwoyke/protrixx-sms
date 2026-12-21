<div class="mx-auto w-full max-w-6xl space-y-6">
    <div class="space-y-1">
        @if ($canManage)
            <a href="{{ route('exams.show', $exam->id) }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline print:hidden">{{ __('ui.exams.setup') }}</a>
        @else
            <a href="{{ route('assessments.index') }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline print:hidden">{{ __('ui.assessments.title') }}</a>
        @endif
        <h1 class="text-2xl font-bold">{{ $exam->name }}: {{ __('ui.exams.results') }}</h1>
        <p class="text-muted">{{ __('ui.exams.term_form', ['form' => $exam->level->name, 'term' => $exam->term->number, 'year' => $exam->term->academicYear->year]) }}</p>
    </div>

    @if ($data['waiting'] > 0)
        <p role="status" class="rounded-lg border border-edge bg-surface-raised px-4 py-3 font-semibold">{{ __('ui.exams.waiting', ['count' => $data['waiting']]) }}</p>
    @endif

    <div class="grid gap-4 sm:grid-cols-3 print:hidden">
        <div>
            <label for="class" class="block text-sm font-semibold">{{ __('ui.exams.class') }}</label>
            <select id="class" wire:model.live="classId" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                <option value="">{{ __('ui.exams.all_classes') }}</option>
                @foreach ($data['classes'] as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                @endforeach
            </select>
        </div>
        @if ($canManage)
            <div>
                <label for="compare" class="block text-sm font-semibold">{{ __('ui.exams.compare') }}</label>
                <select id="compare" wire:model.live="compare" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                    <option value="">{{ __('ui.exams.no_compare') }}</option>
                    @foreach ($others as $other)
                        <option value="{{ $other->id }}">{{ $other->name }} ({{ $other->term->academicYear->year }}, {{ __('ui.assessments.term_number', ['number' => $other->term->number]) }})</option>
                    @endforeach
                </select>
            </div>
        @endif
        <x-ui.field name="search" type="search" :label="__('ui.exams.search')" wire:model.live.debounce.400ms="search" />
    </div>

    <div class="flex flex-wrap items-center gap-4 print:hidden">
        <a href="{{ route('exams.results.export', array_filter(['exam' => $exam->id, 'class' => $classId, 'compare' => $compare])) }}" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.exams.export') }}</a>
        @unless ($data['ranked'])
            <p class="text-sm text-muted">{{ __('ui.exams.ranking_off') }}</p>
        @endunless
    </div>

    @if ($rows->isEmpty())
        <x-ui.card>{{ __('ui.exams.no_results') }}</x-ui.card>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left align-bottom">
                        @if ($data['ranked'] && $rows->contains(fn ($r) => $r['overall'] !== null))
                            <th class="py-2 pr-2">{{ __('ui.exams.position') }}</th>
                        @endif
                        <th class="py-2 pr-2">{{ __('ui.assessments.learner') }}</th>
                        @foreach ($data['subjects'] as $name)
                            <th class="py-2 pr-2">{{ $name }}</th>
                        @endforeach
                        <th class="py-2 pr-2">{{ __('ui.exams.points') }}</th>
                        <th class="py-2 pr-2">{{ __('ui.exams.mean') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr wire:key="row-{{ $row['learner_id'] }}" class="border-t border-edge-subtle align-top">
                            @if ($data['ranked'] && $rows->contains(fn ($r) => $r['overall'] !== null))
                                <td class="py-2 pr-2">
                                    <span class="font-semibold">{{ $row['form_position'] ?? '–' }}</span>
                                    <span class="block text-muted">{{ __('ui.exams.in_class', ['position' => $row['class_position'] ?? '–']) }}</span>
                                </td>
                            @endif
                            <th scope="row" class="py-2 pr-2 text-left font-medium">
                                {{ $row['name'] }}
                                <span class="block text-muted">{{ $row['admission_no'] }} · {{ $row['class'] }}</span>
                            </th>
                            @foreach ($data['subjects'] as $subjectId => $name)
                                @php($score = $row['subjects'][$subjectId] ?? null)
                                <td class="py-2 pr-2">
                                    @if ($score === null)
                                        <span class="text-muted">–</span>
                                    @elseif ($score['status'] === 'graded')
                                        {{ $score['marks'] }} <span class="font-semibold">{{ $score['band'] }}</span>
                                        @if ($data['ranked'])
                                            <span class="block text-muted">#{{ $score['form_position'] }}</span>
                                        @endif
                                    @else
                                        <span class="font-semibold">{{ $score['status'] === 'exempt' ? 'EX' : ($score['absent'] ? 'AB' : __('ui.exams.incomplete')) }}</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="py-2 pr-2">{{ $row['overall']['points'] ?? '–' }}</td>
                            <td class="py-2 pr-2">
                                @if (($row['overall']['status'] ?? null) === 'graded')
                                    <span class="font-semibold">{{ $row['overall']['grade'] }}</span> {{ $row['overall']['mean'] }}
                                @elseif ($row['overall'] !== null)
                                    {{ __('ui.exams.incomplete') }}
                                @else
                                    –
                                @endif
                                @if ($row['deviation'])
                                    <span class="block text-muted">{{ __('ui.exams.change', ['value' => $row['deviation']['mean']]) }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-ui.card class="space-y-3">
            <h2 class="text-lg font-bold">{{ __('ui.exams.subject_means') }}</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left">
                            <th class="py-1 pr-2">{{ __('ui.exams.subject') }}</th>
                            <th class="py-1 pr-2">{{ __('ui.exams.class') }}</th>
                            <th class="py-1 pr-2">{{ __('ui.exams.sat') }}</th>
                            <th class="py-1 pr-2">{{ __('ui.exams.mean_marks') }}</th>
                            <th class="py-1">{{ __('ui.exams.mean') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['means'] as $subjectId => $mean)
                            @foreach (['' => $mean['form']] + $mean['classes'] as $groupId => $average)
                                <tr wire:key="mean-{{ $subjectId }}-{{ $groupId }}" class="border-t border-edge-subtle">
                                    <th scope="row" class="py-1 pr-2 text-left font-medium">{{ $data['subjects'][$subjectId] }}</th>
                                    <td class="py-1 pr-2">{{ $groupId === '' ? $exam->level->name : $data['classes'][$groupId] }}</td>
                                    <td class="py-1 pr-2">{{ $average['count'] }}</td>
                                    <td class="py-1 pr-2">{{ $average['marks'] }}</td>
                                    <td class="py-1">{{ $average['points'] }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ui.card>
    @endif
</div>
