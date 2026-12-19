<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('ui.letter.title', [], $locale) }}</title>
    <style>
        @page { size: A4; margin: 20mm; }
        body { font-family: system-ui, sans-serif; font-size: 12pt; line-height: 1.5; color: black; margin: 0; }
        header { display: flex; gap: 16px; align-items: center; padding-bottom: 12px; border-bottom: 3px solid {{ $school->accent_color ?? 'black' }}; }
        header img { max-height: 80px; max-width: 120px; }
        h1 { font-size: 18pt; margin: 0; }
        h2 { font-size: 14pt; margin: 24px 0 12px; }
        table { border-collapse: collapse; margin: 12px 0; }
        th, td { text-align: left; padding: 4px 24px 4px 0; vertical-align: top; }
        .muted { color: dimgray; font-size: 10pt; margin: 0; }
        .signature { margin-top: 64px; width: 240px; border-top: 1px solid black; padding-top: 4px; }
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

    <p>{{ $application->decided_on?->format('d M Y') }}</p>
    <p>{{ __('ui.letter.greeting', ['name' => $application->guardian_name], $locale) }}</p>

    <h2>{{ __('ui.letter.title', [], $locale) }}</h2>
    <p>{{ __('ui.letter.body', ['name' => $application->learner->fullName(), 'school' => $school->name], $locale) }}</p>

    <table>
        <tr><th>{{ __('ui.letter.admission_no', [], $locale) }}</th><td>{{ $application->learner->admission_no }}</td></tr>
        <tr><th>{{ __('ui.letter.level', [], $locale) }}</th><td>{{ $application->level->name }}</td></tr>
        <tr><th>{{ __('ui.letter.year', [], $locale) }}</th><td>{{ $application->academicYear->year }}</td></tr>
        @if ($termStartsOn)
            <tr><th>{{ __('ui.letter.term_starts', [], $locale) }}</th><td>{{ $termStartsOn->format('d M Y') }}</td></tr>
        @endif
        @if ($application->pathway)
            <tr><th>{{ __('ui.letter.pathway', [], $locale) }}</th><td>{{ __('ui.admissions.pathways.'.$application->pathway, [], $locale) }}</td></tr>
        @endif
        @if ($application->subject_combination)
            <tr><th>{{ __('ui.letter.combination', [], $locale) }}</th><td>{{ $application->subject_combination }}</td></tr>
        @endif
    </table>

    <p>{{ __('ui.letter.closing', [], $locale) }}</p>
    <p class="signature">{{ __('ui.letter.signature', [], $locale) }}</p>
</body>
</html>
