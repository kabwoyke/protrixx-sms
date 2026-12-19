<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold">{{ __('ui.roles.title') }}</h1>
            <p class="text-muted">{{ __('ui.roles.intro') }}</p>
        </div>
        @can('create', \App\Domain\Access\Models\Role::class)
            <x-ui.button :href="route('roles.create')" wire:navigate>{{ __('ui.roles.new') }}</x-ui.button>
        @endcan
    </div>

    @if (session('status'))
        <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
    @endif
    @if ($error)
        <x-ui.alert variant="danger">{{ $error }}</x-ui.alert>
    @endif

    <ul class="space-y-3">
        @foreach ($roles as $role)
            <li wire:key="role-{{ $role->id }}">
                <x-ui.card class="flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-2 font-semibold">
                            {{ $role->name }}
                            @if ($role->template_key === null)
                                <x-ui.badge variant="neutral">{{ __('ui.roles.custom') }}</x-ui.badge>
                            @endif
                        </p>
                        <p class="text-sm text-muted">{{ trans_choice('ui.roles.counts', $role->users_count, ['members' => $role->users_count, 'abilities' => $role->permissions->count()]) }}</p>
                    </div>
                    <div class="flex gap-2">
                        @can('update', $role)
                            <x-ui.button variant="secondary" :href="route('roles.edit', $role->id)" wire:navigate>{{ __('ui.roles.edit') }}</x-ui.button>
                        @endcan
                        @can('delete', $role)
                            <x-ui.button variant="secondary" wire:click="delete('{{ $role->id }}')" wire:confirm="{{ __('ui.roles.confirm_delete') }}">{{ __('ui.roles.delete') }}</x-ui.button>
                        @endcan
                    </div>
                </x-ui.card>
            </li>
        @endforeach
    </ul>
</div>
