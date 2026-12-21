@extends('pdf.report.frame')
@php
    $label = fn (string $key): string => __($key, [], 'en').' / '.__($key, [], 'sw');
    $overall = $data['overall'];
@endphp
@section('results')
    <table>
        <thead>
            <tr>
                <th>{{ $label('ui.card.subject') }}</th>
                <th>{{ $label('ui.card.score') }}</th>
                <th>{{ $label('ui.card.grade') }}</th>
                <th>{{ $label('ui.card.points') }}</th>
                <th>{{ $label('ui.card.subject_position') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($data['subjects'] as $subject)
                <tr>
                    <td>{{ $subject['subject'] }}</td>
                    @if ($subject['status'] === 'graded')
                        <td>{{ $subject['percent'] }}</td><td>{{ $subject['band'] }}</td><td>{{ $subject['points'] }}</td><td>{{ $subject['position'] }}</td>
                    @else
                        <td colspan="4">{{ $subject['status'] === 'exempt' ? 'EX' : ($subject['absent'] ? 'AB' : $label('ui.card.incomplete')) }}</td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="5">{{ $label('ui.card.nothing') }}</td></tr>
            @endforelse
        </tbody>
    </table>
    @if ($overall)
        <div class="facts">
            @if ($overall['status'] === 'graded')
                <span><strong>{{ $label('ui.card.mean_grade') }}:</strong> {{ $overall['grade'] }} ({{ $overall['mean'] }})</span>
                <span><strong>{{ $label('ui.card.total_points') }}:</strong> {{ $overall['points'] }}</span>
            @else
                <span><strong>{{ $label('ui.card.mean_grade') }}:</strong> {{ $label('ui.card.incomplete') }}</span>
            @endif
            @if ($data['class_position'])<span><strong>{{ $label('ui.card.class_position') }}:</strong> {{ $data['class_position'] }}</span>@endif
            @if ($data['form_position'])<span><strong>{{ $label('ui.card.form_position') }}:</strong> {{ $data['form_position'] }}</span>@endif
        </div>
    @endif
@endsection
