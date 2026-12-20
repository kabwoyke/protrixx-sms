<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('ui.timetable.title') }}</title>
    <style>
        body { margin: 0; font-family: system-ui, sans-serif; color: black; font-size: 9pt; }
        header { display: flex; align-items: center; gap: 4mm; border-bottom: 1mm solid {{ $school->accent_color ?? 'black' }}; padding-bottom: 2mm; margin-bottom: 4mm; }
        header img { max-height: 14mm; max-width: 24mm; }
        h1 { font-size: 13pt; margin: 0; }
        h2 { font-size: 10pt; margin: 0; font-weight: 400; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid gray; padding: 1.5mm; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
        tr { break-inside: avoid; }
        .time { width: 28mm; }
        .break { text-align: center; color: dimgray; }
        .lesson { margin: 0 0 1mm; }
    </style>
</head>
<body>
    <header>
        @if ($logo)<img src="{{ $logo }}" alt="">@endif
        <div>
            <h1>{{ $school->name }}</h1>
            <h2>{{ $title }} · {{ __('ui.timetable.term', ['number' => $term->number, 'year' => $term->academicYear->year]) }}</h2>
        </div>
    </header>
    <table>
        <thead>
            <tr>
                <th class="time">{{ __('ui.timetable.period') }}</th>
                @foreach ($days as $day)<th>{{ __('ui.timetable.days.'.$day) }}</th>@endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($periods as $period)
                <tr>
                    <th class="time">{{ $period->name }}<br>{{ $period->hours() }}</th>
                    @if ($period->is_break)
                        <td class="break" colspan="{{ count($days) }}">{{ $period->name }}</td>
                    @else
                        @foreach ($days as $day)
                            <td>
                                @foreach ($lessons->get($day.':'.$period->id, []) as $lesson)
                                    <p class="lesson">
                                        <strong>{{ $lesson->allocation->subject->name }}</strong><br>
                                        @if ($column !== 'class_group_id') {{ $lesson->classGroup->displayName() }} @endif
                                        @if ($column !== 'teacher_membership_id') {{ $lesson->teacher?->user?->name }} @endif
                                        @if ($column !== 'room_id' && $lesson->room) · {{ $lesson->room->name }} @endif
                                    </p>
                                @endforeach
                            </td>
                        @endforeach
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
