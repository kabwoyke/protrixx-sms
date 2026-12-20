<div class="space-y-3 text-sm">
    <div>
        <h3 class="font-semibold">{{ __('ui.teaching.today') }}</h3>
        @if ($home['closed'])
            <p class="text-muted">{{ $home['closed'] }}</p>
        @else
            <ul>
                @forelse ($home['lessons'] as $lesson)
                    <li wire:key="today-{{ $lesson->id }}">{{ $lesson->period->hours() }} · {{ $lesson->allocation->subject->name }} · {{ $lesson->classGroup->displayName() }}@if ($lesson->room) · {{ $lesson->room->name }}@endif</li>
                @empty
                    <li class="text-muted">{{ __('ui.teaching.no_lessons') }}</li>
                @endforelse
            </ul>
        @endif
    </div>
    @if ($home['classTeacherOf']->isNotEmpty())
        <p><span class="font-semibold">{{ __('ui.teaching.class_teacher') }}</span>
            @foreach ($home['classTeacherOf'] as $class)
                @can('learners:view')
                    <a href="{{ route('classes.show', $class) }}" wire:navigate class="inline-flex min-h-11 items-center px-1 text-primary-700 underline">{{ $class->displayName() }}</a>
                @else
                    <span>{{ $class->displayName() }}</span>
                @endcan
            @endforeach
        </p>
    @endif
    <div>
        <h3 class="font-semibold">{{ __('ui.teaching.mine') }}</h3>
        <ul>
            @forelse ($home['allocations'] as $allocation)
                <li wire:key="mine-{{ $allocation->id }}">{{ $allocation->classGroup->displayName() }} · {{ $allocation->subject->name }} · {{ $allocation->lessons_per_week }}</li>
            @empty
                <li class="text-muted">{{ __('ui.teaching.none') }}</li>
            @endforelse
        </ul>
    </div>
    @can('timetable:view')
        <a href="{{ route('timetable.index') }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.teaching.timetable') }}</a>
    @endcan
</div>
