@props(['operation', 'done' => null])

{{-- A background operation's state. Polls only while the work is unfinished. --}}
@if ($operation?->isActive())
    <div wire:poll.3s role="status">
        <x-ui.alert variant="info">{{ __('ui.operations.running') }}</x-ui.alert>
    </div>
@elseif ($operation?->status === 'failed')
    <x-ui.alert variant="danger">{{ $operation->error }}</x-ui.alert>
@elseif ($done !== null && $operation?->status === 'done')
    <x-ui.alert variant="info">{{ __($done, $operation->result ?? []) }}</x-ui.alert>
@endif
