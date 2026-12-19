<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold">{{ __('ui.console.dashboard.title') }}</h1>
            <p class="text-muted">{{ __('ui.console.dashboard.intro') }}</p>
        </div>
        <x-ui.button wire:click="$toggle('creating')" x-data>{{ __('ui.console.dashboard.new') }}</x-ui.button>
    </div>

    @if ($setupUrl)
        <x-ui.alert variant="success">
            <p class="font-semibold">{{ __('ui.console.dashboard.created', ['name' => $createdName]) }}</p>
            <p class="mt-1 text-sm">{{ __('ui.console.dashboard.setup_link_help') }}</p>
            <p class="mt-2 break-all rounded-lg bg-surface-raised px-3 py-2 font-mono text-xs text-content">{{ $setupUrl }}</p>
            <button type="button" wire:click="dismissSetupLink" class="mt-2 text-sm font-semibold underline">{{ __('ui.console.dashboard.setup_link_done') }}</button>
        </x-ui.alert>
    @endif

    @if ($creating)
        <form wire:submit="create" class="space-y-5" novalidate>
            <x-ui.card class="space-y-5">
                <h2 class="text-lg font-semibold">{{ __('ui.console.dashboard.new') }}</h2>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-ui.field name="name" :label="__('ui.console.dashboard.school_name')" :error="$errors->first('name')" wire:model="name" maxlength="120" required />
                    <x-ui.field name="slug" :label="__('ui.console.dashboard.slug')" :hint="__('ui.console.dashboard.slug_hint', ['domain' => config('protrixx.central_domain')])" :error="$errors->first('slug')" wire:model="slug" maxlength="40" required />
                    <x-ui.field name="principal_name" :label="__('ui.console.dashboard.principal_name')" :error="$errors->first('principal_name')" wire:model="principal_name" maxlength="120" required />
                    <x-ui.field name="principal_email" type="email" :label="__('ui.console.dashboard.principal_email')" :error="$errors->first('principal_email')" wire:model="principal_email" maxlength="120" required />
                </div>
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="create">{{ __('ui.console.dashboard.create') }}</x-ui.button>
            </x-ui.card>
        </form>
    @endif

    <x-ui.card>
        <x-ui.field name="search" type="search" :label="__('ui.console.dashboard.search')" wire:model.live.debounce.400ms="search" />
    </x-ui.card>

    @if ($schools->isEmpty())
        <x-ui.card class="text-center text-muted">{{ __('ui.console.dashboard.empty') }}</x-ui.card>
    @else
        <div class="overflow-x-auto rounded-2xl border border-edge-subtle bg-surface-raised">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">{{ __('ui.console.dashboard.title') }}</caption>
                <thead class="border-b border-edge-subtle bg-surface-muted text-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold">{{ __('ui.console.dashboard.school_name') }}</th>
                        <th scope="col" class="px-4 py-3 font-semibold">{{ __('ui.console.dashboard.host') }}</th>
                        <th scope="col" class="px-4 py-3 font-semibold">{{ __('ui.console.dashboard.status') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-edge-subtle">
                    @foreach ($schools as $school)
                        <tr wire:key="school-{{ $school->id }}">
                            <td class="px-4 py-3"><a href="{{ route('console.schools.show', $school->id) }}" wire:navigate class="font-medium text-link underline underline-offset-2">{{ $school->name }}</a></td>
                            <td class="px-4 py-3 text-muted">{{ $school->host() }}</td>
                            <td class="px-4 py-3">
                                <x-ui.badge :variant="$school->isActive() ? 'success' : 'neutral'">{{ __('ui.console.status.'.$school->status->value) }}</x-ui.badge>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $schools->links() }}
    @endif
</div>
