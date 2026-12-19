<section class="space-y-3" aria-labelledby="consent-h">
    <h2 id="consent-h" class="text-lg font-semibold">{{ __('ui.consent.title') }}</h2>

    <x-ui.card class="flex flex-wrap items-start gap-4">
        @if ($photoUrl)
            <img src="{{ $photoUrl }}" alt="{{ __('ui.consent.photo_of', ['name' => $learner->fullName()]) }}" class="h-32 w-32 rounded-lg border border-edge object-cover">
        @else
            <div class="flex h-32 w-32 items-center justify-center rounded-lg border border-edge p-2 text-center text-sm text-muted">
                {{ isset($active['photo']) ? __('ui.consent.no_photo') : __('ui.consent.no_photo_consent') }}
            </div>
        @endif

        @if ($canManage)
            <div class="space-y-3">
                @if (isset($active['photo']))
                    <form wire:submit="uploadPhoto" class="space-y-2">
                        <label for="photo" class="block text-sm font-semibold">{{ __('ui.consent.photo_file') }}</label>
                        <input id="photo" type="file" wire:model="photo" accept=".jpg,.jpeg,.png" class="block">
                        @error('photo') <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="photo,uploadPhoto">{{ __('ui.learners.upload') }}</x-ui.button>
                    </form>
                @endif
                @if ($learner->photo_path)
                    <x-ui.button variant="secondary" wire:click="deletePhoto" wire:confirm="{{ __('ui.consent.confirm_delete_photo') }}">{{ __('ui.consent.delete_photo') }}</x-ui.button>
                @endif
            </div>
        @endif
    </x-ui.card>

    @if ($canConsent)
        <x-ui.card class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="givenBy" class="block text-sm font-semibold">{{ __('ui.consent.given_by') }}</label>
                <select id="givenBy" wire:model="givenBy" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                    <option value="">{{ __('ui.consent.choose_who') }}</option>
                    @foreach ($learner->guardianLinks as $link)
                        <option value="{{ $link->guardian_id }}">{{ $link->guardian->name }} ({{ __('ui.learners.relationships.'.$link->relationship) }})</option>
                    @endforeach
                    @if ($isAdult)
                        <option value="self">{{ __('ui.consent.learner_self') }}</option>
                    @endif
                </select>
                @error('guardian_id') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
            </div>
            <x-ui.field name="givenOn" type="date" :label="__('ui.consent.given_on')" wire:model="givenOn" :error="$errors->first('given_on')" />
        </x-ui.card>
    @endif

    @foreach ($purposes as $purpose)
        @php($open = $active[$purpose->value] ?? null)
        <x-ui.card wire:key="purpose-{{ $purpose->value }}" class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="font-semibold">{{ __('ui.consent.purposes.'.$purpose->value) }}</p>
                <p class="text-sm text-muted">
                    @if ($open)
                        <x-ui.badge variant="neutral">{{ __('ui.consent.given') }}</x-ui.badge>
                        {{ $open->guardian?->name ?? __('ui.consent.learner_self') }} · {{ $open->given_on->format('d M Y') }}
                    @else
                        <x-ui.badge variant="neutral">{{ __('ui.consent.not_given') }}</x-ui.badge>
                    @endif
                </p>
            </div>
            @if ($canConsent)
                @if ($open)
                    <x-ui.button variant="secondary" wire:click="withdraw('{{ $open->id }}')" wire:confirm="{{ __('ui.consent.confirm_withdraw') }}">{{ __('ui.consent.withdraw') }}</x-ui.button>
                @else
                    <x-ui.button variant="secondary" wire:click="give('{{ $purpose->value }}')">{{ __('ui.consent.record') }}</x-ui.button>
                @endif
            @endif
        </x-ui.card>
    @endforeach

    @if ($consents->whereNotNull('withdrawn_at')->isNotEmpty())
        <details>
            <summary class="cursor-pointer font-semibold">{{ __('ui.consent.history') }}</summary>
            <ul class="mt-2 space-y-1 text-sm text-muted">
                @foreach ($consents->whereNotNull('withdrawn_at') as $old)
                    <li wire:key="old-{{ $old->id }}">
                        {{ __('ui.consent.purposes.'.$old->purpose->value) }} · {{ $old->guardian?->name ?? __('ui.consent.learner_self') }} ·
                        {{ $old->given_on->format('d M Y') }} → {{ __('ui.consent.withdrawn') }} {{ \App\Support\Time\Clock::format($old->withdrawn_at) }}
                    </li>
                @endforeach
            </ul>
        </details>
    @endif
</section>
