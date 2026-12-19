<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.members.title') }}</h1>
        <p class="text-muted">{{ __('ui.members.intro') }}</p>
    </div>

    @if ($error)
        <x-ui.alert variant="danger">{{ $error }}</x-ui.alert>
    @endif

    <ul class="space-y-3">
        @foreach ($memberships as $membership)
            <li wire:key="member-{{ $membership->id }}">
                <x-ui.card class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="flex flex-wrap items-center gap-2 font-semibold">
                                {{ $membership->user->name }}
                                @if ($membership->status !== 'active')
                                    <x-ui.badge variant="neutral">{{ __('ui.members.suspended') }}</x-ui.badge>
                                @endif
                            </p>
                            <p class="text-sm text-muted">{{ $membership->user->roles->pluck('name')->join(', ') ?: __('ui.members.no_roles') }}</p>
                        </div>
                        @if ($canManage)
                            <div class="flex flex-wrap gap-2">
                                <x-ui.button variant="secondary" wire:click="edit('{{ $membership->id }}')">{{ __('ui.members.change_roles') }}</x-ui.button>
                                @if ($membership->status === 'active')
                                    <x-ui.button variant="secondary" wire:click="setStatus('{{ $membership->id }}', 'suspended')" wire:confirm="{{ __('ui.members.confirm_suspend') }}">{{ __('ui.members.suspend') }}</x-ui.button>
                                @else
                                    <x-ui.button variant="secondary" wire:click="setStatus('{{ $membership->id }}', 'active')">{{ __('ui.members.reactivate') }}</x-ui.button>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if ($editing === $membership->id)
                        <form wire:submit="saveRoles" class="space-y-3 border-t border-edge-subtle pt-4">
                            <fieldset>
                                <legend class="font-semibold">{{ __('ui.members.roles_of', ['name' => $membership->user->name]) }}</legend>
                                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                    @foreach ($roles as $role)
                                        <label wire:key="pick-{{ $membership->id }}-{{ $role->id }}" class="flex items-center gap-3">
                                            <input type="checkbox" value="{{ $role->id }}" wire:model="roleIds" class="size-5 rounded border-edge accent-primary-700">
                                            <span>{{ $role->name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                            <div class="flex gap-3">
                                <x-ui.button type="submit">{{ __('ui.save') }}</x-ui.button>
                                <x-ui.button type="button" variant="secondary" wire:click="cancel">{{ __('ui.cancel') }}</x-ui.button>
                            </div>
                        </form>
                    @endif
                </x-ui.card>
            </li>
        @endforeach
    </ul>
</div>
