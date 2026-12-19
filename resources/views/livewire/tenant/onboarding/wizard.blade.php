@php
    $steps = [1 => 'profile', 2 => 'branding', 3 => 'calendar', 4 => 'review'];
    $inputClass = 'mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5 text-base text-content focus:outline-2 focus:outline-offset-2 focus:outline-focus';
@endphp

<div class="mx-auto w-full max-w-3xl space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.onboarding.title') }}</h1>
        <p class="text-muted">{{ __('ui.onboarding.intro') }}</p>
    </div>

    <nav aria-label="{{ __('ui.onboarding.progress') }}">
        <ol class="grid grid-cols-4 gap-2">
            @foreach ($steps as $n => $key)
                <li>
                    <button type="button" wire:click="go({{ $n }})" @disabled($n > max($reached, 1))
                            @if ($n === $step) aria-current="step" @endif
                            class="w-full rounded-lg border px-2 py-2 text-center text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-50 {{ $n === $step ? 'border-action bg-action text-on-action' : 'border-edge bg-surface-raised text-content hover:bg-surface-muted' }}">
                        <span class="block text-xs font-normal opacity-80">{{ __('ui.onboarding.step', ['n' => $n]) }}</span>
                        {{ __('ui.onboarding.'.$key.'.name') }}
                    </button>
                </li>
            @endforeach
        </ol>
    </nav>

    @if ($step === 1)
        <form wire:submit="saveProfile" class="space-y-6" novalidate>
            <x-ui.card class="space-y-5">
                <h2 class="text-lg font-semibold">{{ __('ui.onboarding.profile.heading') }}</h2>

                <x-ui.field name="name" :label="__('ui.onboarding.profile.name')" :error="$errors->first('name')" wire:model="name" maxlength="120" required />

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="ownership" class="block text-sm font-semibold">{{ __('ui.onboarding.profile.ownership') }}</label>
                        <select id="ownership" wire:model="ownership" class="{{ $inputClass }}">
                            <option value="">{{ __('ui.onboarding.choose') }}</option>
                            @foreach ($ownerships as $option)
                                <option value="{{ $option->value }}">{{ __('ui.onboarding.ownership.'.$option->value) }}</option>
                            @endforeach
                        </select>
                        @error('ownership') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="residence" class="block text-sm font-semibold">{{ __('ui.onboarding.profile.residence') }}</label>
                        <select id="residence" wire:model="residence" class="{{ $inputClass }}">
                            <option value="">{{ __('ui.onboarding.choose') }}</option>
                            @foreach ($residences as $option)
                                <option value="{{ $option->value }}">{{ __('ui.onboarding.residence.'.$option->value) }}</option>
                            @endforeach
                        </select>
                        @error('residence') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                    </div>
                </div>

                <fieldset>
                    <legend class="text-sm font-semibold">{{ __('ui.onboarding.profile.levels') }}</legend>
                    <p class="text-sm text-muted">{{ __('ui.onboarding.profile.levels_hint') }}</p>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        @foreach ($allLevels as $level)
                            <label wire:key="level-{{ $level->value }}" class="flex cursor-pointer items-center gap-3 rounded-lg border border-edge px-3 py-2">
                                <input type="checkbox" value="{{ $level->value }}" wire:model="levels" class="size-5 shrink-0 rounded border-edge accent-primary-700">
                                <span>{{ __('ui.onboarding.levels.'.$level->value) }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('levels') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                </fieldset>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="county" class="block text-sm font-semibold">{{ __('ui.onboarding.profile.county') }}</label>
                        <select id="county" wire:model="county" class="{{ $inputClass }}">
                            <option value="">{{ __('ui.onboarding.choose') }}</option>
                            @foreach ($counties as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </select>
                        @error('county') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                    </div>
                    <x-ui.field name="sub_county" :label="__('ui.onboarding.profile.sub_county')" :error="$errors->first('sub_county')" wire:model="sub_county" maxlength="80" />
                </div>
            </x-ui.card>

            <x-ui.card class="space-y-5">
                <h2 class="text-lg font-semibold">{{ __('ui.onboarding.profile.identifiers') }}</h2>
                <p class="text-sm text-muted">{{ __('ui.onboarding.profile.identifiers_hint') }}</p>
                <div class="grid gap-5 sm:grid-cols-3">
                    <x-ui.field name="uic" :label="__('ui.onboarding.profile.uic')" :error="$errors->first('uic')" wire:model="uic" maxlength="30" />
                    <x-ui.field name="knec_code" :label="__('ui.onboarding.profile.knec')" :error="$errors->first('knec_code')" wire:model="knec_code" maxlength="30" />
                    <x-ui.field name="nemis_code" :label="__('ui.onboarding.profile.nemis')" :error="$errors->first('nemis_code')" wire:model="nemis_code" maxlength="30" />
                </div>
            </x-ui.card>

            <x-ui.card class="space-y-5">
                <h2 class="text-lg font-semibold">{{ __('ui.onboarding.profile.letterhead') }}</h2>
                <x-ui.field name="motto" :label="__('ui.onboarding.profile.motto')" :error="$errors->first('motto')" wire:model="motto" maxlength="120" />
                <x-ui.field name="postal_address" :label="__('ui.onboarding.profile.postal_address')" :error="$errors->first('postal_address')" wire:model="postal_address" maxlength="120" />
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.field name="contact_phone" type="tel" :label="__('ui.onboarding.profile.phone')" :error="$errors->first('contact_phone')" wire:model="contact_phone" maxlength="20" />
                    <x-ui.field name="contact_email" type="email" :label="__('ui.onboarding.profile.email')" :error="$errors->first('contact_email')" wire:model="contact_email" maxlength="120" />
                </div>
            </x-ui.card>

            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="saveProfile">{{ __('ui.onboarding.save_next') }}</x-ui.button>
        </form>
    @elseif ($step === 2)
        <form wire:submit="saveBranding" class="space-y-6" novalidate>
            <x-ui.card class="space-y-5">
                <h2 class="text-lg font-semibold">{{ __('ui.onboarding.branding.heading') }}</h2>
                <p class="text-sm text-muted">{{ __('ui.onboarding.branding.intro') }}</p>

                <div>
                    <label for="accent_color_text" class="block text-sm font-semibold">{{ __('ui.onboarding.branding.accent') }}</label>
                    <div class="mt-1.5 flex items-center gap-3">
                        <input type="color" aria-label="{{ __('ui.onboarding.branding.accent') }}" value="{{ $previewAccent ?? $defaultAccent }}" x-data x-on:input="$wire.set('accent_color', $event.target.value)" class="h-11 w-14 cursor-pointer rounded-lg border border-edge bg-surface-raised p-1">
                        <input id="accent_color_text" type="text" wire:model.blur="accent_color" maxlength="7" placeholder="{{ $defaultAccent }}" class="{{ $inputClass }} max-w-40 font-mono">
                    </div>
                    @error('accent_color') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ __('ui.onboarding.branding.accent_invalid') }}</p> @enderror
                    @if ($accentNote)
                        <p class="mt-1.5 text-sm text-muted">{{ $accentNote }}</p>
                    @endif
                </div>

                @if ($previewAccent)
                    <div class="overflow-hidden rounded-lg border border-edge" aria-label="{{ __('ui.onboarding.branding.preview') }}">
                        <div class="px-4 py-3 text-base font-semibold text-white" style="background-color: {{ $previewAccent }}">{{ $name }}</div>
                        <div class="bg-surface-raised px-4 py-3 text-sm text-muted">{{ __('ui.onboarding.branding.preview_note') }}</div>
                    </div>
                @endif

                <div>
                    <label for="logo" class="block text-sm font-semibold">{{ __('ui.onboarding.branding.logo') }}</label>
                    <p class="text-sm text-muted">{{ __('ui.onboarding.branding.logo_hint') }}</p>
                    @if ($hasLogo && ! $logo)
                        <img src="{{ route('school.logo') }}" alt="{{ __('ui.onboarding.branding.logo_current') }}" class="mt-2 h-20 w-auto rounded-lg border border-edge bg-white p-2">
                        <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" wire:model="remove_logo" class="size-4 rounded border-edge accent-primary-700"> {{ __('ui.onboarding.branding.remove_logo') }}</label>
                    @endif
                    @if ($logo)
                        <img src="{{ $logo->temporaryUrl() }}" alt="{{ __('ui.onboarding.branding.logo_new') }}" class="mt-2 h-20 w-auto rounded-lg border border-edge bg-white p-2">
                    @endif
                    <input id="logo" type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp" class="mt-2 block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-action file:px-4 file:py-2 file:font-semibold file:text-on-action">
                    <div wire:loading wire:target="logo" class="mt-1 text-sm text-muted">{{ __('ui.loading') }}</div>
                    @error('logo') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                </div>
            </x-ui.card>

            <div class="flex gap-3">
                <x-ui.button variant="secondary" wire:click="go(1)">{{ __('ui.onboarding.back') }}</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="saveBranding">{{ __('ui.onboarding.save_next') }}</x-ui.button>
            </div>
        </form>
    @elseif ($step === 3)
        <form wire:submit="saveCalendar" class="space-y-6" novalidate>
            <x-ui.card class="space-y-5">
                <h2 class="text-lg font-semibold">{{ __('ui.onboarding.calendar.heading') }}</h2>
                <p class="text-sm text-muted">{{ __('ui.onboarding.calendar.intro') }}</p>

                <div class="grid gap-5 sm:grid-cols-3">
                    <x-ui.field name="year" type="number" :label="__('ui.onboarding.calendar.year')" :error="$errors->first('year')" wire:model.live.debounce.500ms="year" min="2000" max="2100" />
                    <x-ui.field name="starts_on" type="date" :label="__('ui.onboarding.calendar.year_starts')" :error="$errors->first('starts_on')" wire:model="starts_on" />
                    <x-ui.field name="ends_on" type="date" :label="__('ui.onboarding.calendar.year_ends')" :error="$errors->first('ends_on')" wire:model="ends_on" />
                </div>
                @if (in_array($year, $yearsSaved, true))
                    <p class="text-sm text-muted">{{ __('ui.onboarding.calendar.editing', ['year' => $year]) }}</p>
                @endif

                @foreach ([1, 2, 3] as $n)
                    <fieldset wire:key="term-{{ $n }}" class="rounded-lg border border-edge p-4">
                        <legend class="px-1 text-sm font-semibold">{{ __('ui.onboarding.calendar.term', ['n' => $n]) }}</legend>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-ui.field name="term-{{ $n }}-starts" type="date" :label="__('ui.onboarding.calendar.opens')" :error="$errors->first('terms.'.$n.'.starts_on')" wire:model="terms.{{ $n }}.starts_on" />
                            <x-ui.field name="term-{{ $n }}-ends" type="date" :label="__('ui.onboarding.calendar.closes')" :error="$errors->first('terms.'.$n.'.ends_on')" wire:model="terms.{{ $n }}.ends_on" />
                        </div>
                    </fieldset>
                @endforeach
            </x-ui.card>

            <div class="flex gap-3">
                <x-ui.button variant="secondary" wire:click="go(2)">{{ __('ui.onboarding.back') }}</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="saveCalendar">{{ __('ui.onboarding.save_next') }}</x-ui.button>
            </div>
        </form>
    @else
        <div class="space-y-6">
            <x-ui.card class="space-y-3">
                <h2 class="text-lg font-semibold">{{ __('ui.onboarding.review.heading') }}</h2>
                <p class="text-sm text-muted">{{ __('ui.onboarding.review.intro') }}</p>
                <dl class="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                    <div><dt class="text-muted">{{ __('ui.onboarding.profile.name') }}</dt><dd class="font-medium">{{ $name }}</dd></div>
                    <div><dt class="text-muted">{{ __('ui.onboarding.profile.county') }}</dt><dd class="font-medium">{{ $county ?: '—' }}</dd></div>
                    <div><dt class="text-muted">{{ __('ui.onboarding.profile.levels') }}</dt><dd class="font-medium">{{ collect($levels)->map(fn ($l) => __('ui.onboarding.levels.'.$l))->join(', ') ?: '—' }}</dd></div>
                    <div><dt class="text-muted">{{ __('ui.onboarding.review.years') }}</dt><dd class="font-medium">{{ implode(', ', $yearsSaved) ?: '—' }}</dd></div>
                </dl>
            </x-ui.card>

            @error('profile') <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror
            @error('calendar') <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror

            <div class="flex gap-3">
                <x-ui.button variant="secondary" wire:click="go(3)">{{ __('ui.onboarding.back') }}</x-ui.button>
                <x-ui.button wire:click="finish" wire:loading.attr="disabled" wire:target="finish">{{ __('ui.onboarding.finish') }}</x-ui.button>
            </div>
        </div>
    @endif
</div>
