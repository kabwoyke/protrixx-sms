@extends('pdf.report.frame')
@php
    // Pre-primary reports speak in levels only; marks appear from lower primary up.
    $marks = $data['band'] !== 'pre_primary';
    $points = in_array($data['band'], ['junior', 'senior'], true);
    $label = fn (string $key): string => __($key, [], 'en').' / '.__($key, [], 'sw');
@endphp
@section('results')
    <table>
        <thead>
            <tr>
                <th>{{ $label('ui.card.learning_area') }}</th>
                @if ($marks)<th>{{ $label('ui.card.parts') }}</th><th>{{ $label('ui.card.score') }}</th>@endif
                <th>{{ $label('ui.card.level') }}</th>
                @if ($points)<th>{{ $label('ui.card.points') }}</th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse ($data['subjects'] as $subject)
                <tr>
                    <td>{{ $subject['subject'] }}</td>
                    @if ($marks)
                        <td>@foreach ($subject['components'] as $part){{ __('ui.assessments.types.'.$part['type']) }} {{ $part['percent'] ?? '–' }} ({{ $part['weight'] }}%)@if (! $loop->last), @endif @endforeach</td>
                        <td>{{ $subject['percent'] ?? '' }}</td>
                    @endif
                    <td>{{ $subject['status'] === 'incomplete' ? $label('ui.card.incomplete') : ($subject['status'] === 'exempt' ? 'EX' : $subject['band']) }}</td>
                    @if ($points)<td>{{ $subject['points'] }}</td>@endif
                </tr>
            @empty
                <tr><td colspan="5">{{ $label('ui.card.nothing') }}</td></tr>
            @endforelse
        </tbody>
    </table>
    @if ($data['class_position'])
        <p><strong>{{ $label('ui.card.class_position') }}:</strong> {{ $data['class_position'] }}</p>
    @endif

    @if ($data['ratings'] !== [])
        <h2>{{ $label('ui.card.ratings') }}@if ($data['ratings_stub']) ({{ $label('ui.card.stub') }})@endif</h2>
        <table>
            <tbody>
                @foreach ($data['ratings'] as $rating)
                    <tr><td>{{ $rating['item'] }}</td><td>{{ $rating['rating'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
