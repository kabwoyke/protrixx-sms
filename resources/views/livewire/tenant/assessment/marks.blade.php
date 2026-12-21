<div class="mx-auto w-full max-w-3xl space-y-4">
    @vite('resources/js/marks.ts')

    <div class="space-y-1">
        <a href="{{ route('assessments.index') }}" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.assessments.title') }}</a>
        <h1 class="text-2xl font-bold">{{ $assessment->title }}</h1>
        <p class="text-muted">
            {{ $assessment->allocation->classGroup->displayName() }} · {{ $assessment->allocation->subject->name }} ·
            {{ $assessment->out_of ? __('ui.assessments.out_of_n', ['number' => $assessment->out_of]) : __('ui.assessments.by_level') }}
        </p>
        <p class="text-sm text-muted">{{ $assessment->out_of ? __('ui.assessments.type_marks') : __('ui.assessments.type_levels', ['codes' => implode(', ', $codes)]) }}</p>
    </div>

    <div wire:ignore
         x-data="markGrid(@js(['url' => route('api.v1.sync.assessments.show', $assessment->id), 'userId' => auth()->id(), 'assessmentId' => $assessment->id]))"
         class="space-y-3">
        <p x-show="loading" role="status">{{ __('ui.loading') }}</p>
        <p x-show="unavailable" x-cloak role="alert" class="font-semibold text-danger">{{ __('ui.assessments.grid_unavailable') }}</p>

        <div x-show="!loading && !unavailable" x-cloak class="space-y-3">
            <p role="status" aria-live="polite" class="rounded-lg border border-edge bg-surface-raised px-4 py-2 text-sm font-semibold" x-text="stateText()"></p>
            <p x-show="status !== 'draft'" class="font-semibold">{{ __('ui.assessments.grid_closed') }}</p>
            <p x-show="withoutChoice > 0" class="text-sm text-muted"><span x-text="withoutChoice"></span> {{ __('ui.assessments.without_choice') }}</p>

            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left">
                        <th class="py-2 pr-2">{{ __('ui.assessments.learner') }}</th>
                        <th class="py-2 pr-2">{{ __('ui.assessments.entry') }}</th>
                        <th class="py-2">{{ __('ui.assessments.level') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="(row, index) in rows" :key="row.id">
                        <tr class="border-t border-edge-subtle align-top">
                            <th scope="row" class="py-2 pr-2 text-left font-medium">
                                <span x-text="row.name"></span>
                                <span class="block text-muted" x-text="row.admissionNo"></span>
                            </th>
                            <td class="py-2 pr-2">
                                <input type="text" autocomplete="off" autocapitalize="characters" spellcheck="false"
                                       :id="'mark-' + index" :data-learner="row.id" :aria-label="row.name" :aria-invalid="row.problem !== ''"
                                       :readonly="status !== 'draft'" x-model="row.text"
                                       x-on:input.debounce.700ms="commit(row)" x-on:blur="commit(row)"
                                       x-on:keydown.enter="commit(row); move($event, index, 1)"
                                       x-on:keydown.arrow-down="move($event, index, 1)" x-on:keydown.arrow-up="move($event, index, -1)"
                                       x-on:paste="paste($event, index)"
                                       class="w-24 rounded-lg border border-edge bg-surface-raised px-3 py-2 text-base">
                                <p x-show="row.problem" x-text="row.problem" role="alert" class="mt-1 font-semibold text-danger"></p>
                                <div x-show="row.conflict !== null" class="mt-1 space-y-1">
                                    <p class="font-semibold">{{ __('ui.assessments.conflict') }} <span x-text="row.conflict"></span></p>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" x-on:click="settle(row, false)" class="min-h-11 rounded-lg border border-edge px-3">{{ __('ui.assessments.keep') }}</button>
                                        <button type="button" x-on:click="settle(row, true)" class="min-h-11 rounded-lg border border-edge px-3">{{ __('ui.assessments.use_other') }}</button>
                                    </div>
                                </div>
                            </td>
                            <td class="py-2">
                                <span class="font-semibold" x-text="row.level"></span>
                                <span x-show="row.waiting" class="block text-muted">{{ __('ui.assessments.not_sent') }}</span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
            <p x-show="rows.length === 0">{{ __('ui.assessments.no_learners') }}</p>
        </div>
    </div>
</div>
