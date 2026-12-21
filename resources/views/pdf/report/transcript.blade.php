@php
    $label = fn (string $key, array $with = []): string => __($key, $with, 'en').' / '.__($key, $with, 'sw');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $label('ui.documents.'.$kind) }}</title>
    <style>
        @page { size: A4; margin: 15mm; }
        body { margin: 0; font-family: system-ui, sans-serif; font-size: 10.5pt; line-height: 1.45; color: black; }
        header { display: flex; gap: 12px; align-items: center; padding-bottom: 8px; border-bottom: 3px solid {{ $school->accent_color ?? 'black' }}; }
        header img { max-height: 64px; max-width: 110px; }
        h1 { font-size: 15pt; margin: 0; }
        h2 { font-size: 11.5pt; margin: 14px 0 6px; }
        .muted { color: dimgray; font-size: 8.5pt; margin: 0; }
        .provisional { margin: 8px 0; padding: 3px 6px; border: 1px dashed gray; font-size: 8.5pt; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid silver; padding: 3px 6px; text-align: left; vertical-align: top; }
        tr { break-inside: avoid; }
        .signoff { display: flex; gap: 48px; margin-top: 48px; break-inside: avoid; }
        .line { border-top: 1px solid black; padding-top: 3px; min-width: 210px; }
    </style>
</head>
<body>
    <header>
        @if ($logo)<img src="{{ $logo }}" alt="">@endif
        <div>
            <h1>{{ $school->name }}</h1>
            <p class="muted">{{ collect([$school->postal_address, $school->contact_phone, $school->contact_email])->filter()->join(' · ') }}</p>
        </div>
    </header>
    <p class="provisional">{{ $label('ui.documents.provisional') }}</p>
    <h2>{{ $label('ui.documents.'.$kind) }}</h2>
    <table>
        <tr><th>{{ $label('ui.card.name') }}</th><td>{{ $learner->fullName() }}</td></tr>
        <tr><th>{{ $label('ui.card.admission_no') }}</th><td>{{ $learner->admission_no }}</td></tr>
        <tr><th>{{ $label('ui.documents.born') }}</th><td>{{ $learner->date_of_birth->format('d M Y') }}</td></tr>
        @if ($learner->upi)<tr><th>UPI</th><td>{{ $learner->upi }}</td></tr>@endif
        @if ($learner->knec_assessment_no)<tr><th>{{ $label('ui.card.assessment_no') }}</th><td>{{ $learner->knec_assessment_no }}</td></tr>@endif
        @if ($learner->admitted_on)<tr><th>{{ $label('ui.documents.admitted') }}</th><td>{{ $learner->admitted_on->format('d M Y') }}</td></tr>@endif
    </table>

    @forelse ($years as $year => $rows)
        <h2>{{ $year }}</h2>
        <table>
            <thead><tr><th>{{ $label('ui.card.subject') }}</th><th>{{ $label('ui.documents.mean') }}</th></tr></thead>
            <tbody>@foreach ($rows as $row)<tr><td>{{ $row['subject'] }}</td><td>{{ $row['percent'] }}</td></tr>@endforeach</tbody>
        </table>
    @empty
        <p>{{ $label('ui.card.nothing') }}</p>
    @endforelse

    @if ($national->isNotEmpty())
        <h2>{{ $label('ui.documents.national') }}</h2>
        <table>
            <tbody>@foreach ($national as $r)<tr><td>{{ strtoupper($r->exam->value) }} {{ $r->year }}</td><td>{{ $r->subject }}</td><td>{{ $r->score }}</td><td>{{ $r->level }}</td></tr>@endforeach</tbody>
        </table>
    @endif

    @if ($archive !== [])
        <h2>{{ $label('ui.documents.earlier') }}</h2>
        <table>
            <tbody>
                @foreach ($archive as $r)
                    <tr><td>{{ __('ui.archive.types.'.$r['exam']) }} {{ $r['level'] }} {{ $r['year'] }}@if ($r['term']) · T{{ $r['term'] }}@endif</td><td>{{ $r['subject'] }}</td><td>{{ $r['score'] }}@if ($r['out_of']) / {{ $r['out_of'] }}@endif</td><td>{{ $r['grade'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="signoff">
        <div class="line">{{ $label('ui.card.head_signature') }}</div>
        <div class="line">{{ $label('ui.documents.stamp') }}</div>
    </div>
    <p class="muted">{{ $label('ui.documents.issued', ['date' => $issuedOn]) }}</p>
</body>
</html>
