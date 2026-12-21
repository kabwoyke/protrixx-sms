<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.grading.title') }}</h1>
        <p class="text-muted">{{ __('ui.grading.intro') }}</p>
    </div>

    @if (session('status'))
        <p role="status" class="rounded-lg border border-edge bg-surface-raised px-4 py-3">{{ session('status') }}</p>
    @endif

    <ul class="space-y-3">
        @forelse ($families as $familyId => $versions)
            <li wire:key="family-{{ $familyId }}">
                <x-ui.card class="space-y-3">
                    <p class="font-semibold">{{ $versions->first()->name }}</p>
                    <ul class="space-y-2">
                        @foreach ($versions as $version)
                            <li wire:key="scheme-{{ $version->id }}" class="flex flex-wrap items-center justify-between gap-2">
                                <span class="flex flex-wrap items-center gap-2 text-sm">
                                    {{ __('ui.grading.version', ['number' => $version->version]) }}
                                    <x-ui.badge variant="neutral">{{ $version->isPublished() ? __('ui.grading.published') : __('ui.grading.draft') }}</x-ui.badge>
                                    <span class="text-muted">{{ collect($version->definition['bands'])->map(fn ($band) => $band['code'].' '.$band['min'].'–'.$band['max'])->implode(', ') }}</span>
                                </span>
                                @if ($canManage)
                                    @if (! $version->isPublished())
                                        <x-ui.button type="button" variant="secondary" wire:click="edit('{{ $version->id }}')">{{ __('ui.learners.edit') }}</x-ui.button>
                                    @elseif ($loop->first)
                                        <x-ui.button type="button" variant="secondary" wire:click="newVersion('{{ $version->id }}')">{{ __('ui.grading.new_version') }}</x-ui.button>
                                    @endif
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </x-ui.card>
            </li>
        @empty
            <li><x-ui.card>{{ __('ui.grading.empty') }}</x-ui.card></li>
        @endforelse
    </ul>

    @if ($editing)
        <x-ui.card class="space-y-4">
            <h2 class="text-lg font-bold">{{ __('ui.grading.editing', ['name' => $editing->name, 'number' => $editing->version]) }}</h2>

            @if (! empty($editing->definition['verify']))
                <div class="text-sm">
                    <p class="font-semibold">{{ __('ui.grading.unverified') }}</p>
                    <ul class="list-disc pl-5 text-muted">
                        @foreach ($editing->definition['verify'] as $item)
                            <li>{{ $item }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($errors->any())
                <ul role="alert" class="list-disc pl-5 font-semibold">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif

            <form wire:submit="save" class="space-y-4" novalidate>
                <x-ui.field name="form.name" :label="__('ui.grading.name')" wire:model="form.name" :error="$errors->first('name')" />

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left">
                                <th class="py-1 pr-2">{{ __('ui.grading.level') }}</th>
                                <th class="py-1 pr-2">{{ __('ui.grading.label') }}</th>
                                <th class="py-1 pr-2">{{ __('ui.grading.from') }}</th>
                                <th class="py-1 pr-2">{{ __('ui.grading.to') }}</th>
                                <th class="py-1">{{ __('ui.grading.points') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($editing->definition['bands'] as $i => $band)
                                <tr wire:key="band-{{ $band['code'] }}">
                                    <th scope="row" class="pr-2 text-left">{{ $band['code'] }}</th>
                                    @foreach (['label', 'min', 'max', 'points'] as $field)
                                        <td class="py-1 pr-2">
                                            <input type="text" wire:model="form.bands.{{ $i }}.{{ $field }}" @if ($field !== 'label') inputmode="decimal" @endif
                                                aria-label="{{ $band['code'] }} {{ __('ui.grading.fields.'.$field) }}" class="block w-full rounded-lg border border-edge bg-surface-raised px-2 py-2">
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="mode" class="block text-sm font-semibold">{{ __('ui.grading.rounding') }}</label>
                        <select id="mode" wire:model="form.mode" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                            @foreach (['half_up', 'half_even', 'down', 'up'] as $mode)
                                <option value="{{ $mode }}">{{ __('ui.grading.modes.'.$mode) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-ui.field name="form.decimals" type="number" :label="__('ui.grading.decimals')" wire:model="form.decimals" :error="$errors->first('decimals')" />
                    <div>
                        <label for="aggregation" class="block text-sm font-semibold">{{ __('ui.grading.aggregation') }}</label>
                        <select id="aggregation" wire:model="form.aggregation" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                            @foreach (['none', 'mean', 'best_n'] as $type)
                                <option value="{{ $type }}">{{ __('ui.grading.aggregations.'.$type) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-ui.field name="form.best_n" type="number" :label="__('ui.grading.best_n')" wire:model="form.best_n" :error="$errors->first('best_n')" />
                    @foreach ($editing->definition['weighting'] ?? [] as $i => $part)
                        <x-ui.field name="form.weighting.{{ $i }}" inputmode="decimal" :label="__('ui.grading.weight', ['component' => __('ui.grading.components.'.$part['component'])])" wire:model="form.weighting.{{ $i }}" />
                    @endforeach
                </div>

                @if (isset($editing->definition['mean_grade']))
                    <fieldset class="space-y-3">
                        <legend class="font-semibold">{{ __('ui.grading.mean_grade.title') }}</legend>
                        <p class="text-sm text-muted">{{ __('ui.grading.mean_grade.help') }}</p>
                        @foreach ($form['compulsory'] ?? [] as $i => $roles)
                            <fieldset wire:key="compulsory-{{ $i }}" class="flex flex-wrap items-center gap-3 rounded-lg border border-edge p-3">
                                <legend class="px-1 text-sm">{{ __('ui.grading.mean_grade.choice', ['number' => $i + 1]) }}</legend>
                                @foreach (\App\Domain\Assessment\Grading\SchemeValidator::ROLES as $role)
                                    <label class="flex min-h-11 items-center gap-2 text-sm">
                                        <input type="checkbox" value="{{ $role }}" wire:model="form.compulsory.{{ $i }}" class="h-5 w-5">
                                        {{ __('ui.grading.roles.'.$role) }}
                                    </label>
                                @endforeach
                                <x-ui.button type="button" variant="secondary" wire:click="removeCompulsory({{ $i }})">{{ __('ui.grading.mean_grade.remove') }}</x-ui.button>
                            </fieldset>
                        @endforeach
                        <x-ui.button type="button" variant="secondary" wire:click="addCompulsory">{{ __('ui.grading.mean_grade.add') }}</x-ui.button>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <x-ui.field name="form.others" type="number" :label="__('ui.grading.mean_grade.others')" wire:model="form.others" :error="$errors->first('others')" />
                            <div>
                                <label for="mean_rounding" class="block text-sm font-semibold">{{ __('ui.grading.mean_grade.rounding') }}</label>
                                <select id="mean_rounding" wire:model="form.mean_rounding" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                                    @foreach (['half_up', 'half_even', 'down', 'up'] as $mode)
                                        <option value="{{ $mode }}">{{ __('ui.grading.modes.'.$mode) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </fieldset>
                @endif

                @if (! empty($editing->definition['verify']))
                    <label class="flex min-h-11 items-center gap-3">
                        <input type="checkbox" wire:model="confirmed" class="h-5 w-5">
                        <span>{{ __('ui.grading.confirm') }}</span>
                    </label>
                @endif

                <div class="flex flex-wrap gap-3">
                    <x-ui.button type="submit" variant="secondary">{{ __('ui.grading.save_draft') }}</x-ui.button>
                    <x-ui.button type="button" wire:click="publish" wire:confirm="{{ __('ui.grading.publish_warning') }}">{{ __('ui.grading.publish') }}</x-ui.button>
                    <x-ui.button type="button" variant="secondary" wire:click="delete">{{ __('ui.grading.delete_draft') }}</x-ui.button>
                    <x-ui.button type="button" variant="secondary" wire:click="close">{{ __('ui.cancel') }}</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    @endif

    @if ($canManage)
        <x-ui.card>
            <form wire:submit="create" class="grid gap-4 sm:grid-cols-2" novalidate>
                <p class="font-semibold sm:col-span-2">{{ __('ui.grading.start') }}</p>
                <div>
                    <label for="template" class="block text-sm font-semibold">{{ __('ui.grading.template') }}</label>
                    <select id="template" wire:model="template" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        <option value="">{{ __('ui.grading.choose_template') }}</option>
                        @foreach ($templates as $id => $option)
                            <option value="{{ $id }}">{{ $option['name'] }}</option>
                        @endforeach
                    </select>
                    @error('template') <p class="mt-1 text-sm font-semibold">{{ $message }}</p> @enderror
                </div>
                <x-ui.field name="newName" :label="__('ui.grading.name')" wire:model="newName" :error="$errors->first('name')" />
                <div class="sm:col-span-2"><x-ui.button type="submit">{{ __('ui.grading.create') }}</x-ui.button></div>
            </form>
        </x-ui.card>
    @endif
</div>
