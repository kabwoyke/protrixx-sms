@php
    $both = fn (string $key, array $with = []): string => __($key, $with, 'en').' / '.__($key, $with, 'sw');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $both('ui.card.title') }}</title>
    <style>
        @page { size: A4; margin: 12mm; }
        body { margin: 0; font-family: system-ui, sans-serif; font-size: 9.5pt; line-height: 1.35; color: black; }
        header { display: flex; gap: 12px; align-items: center; padding-bottom: 6px; border-bottom: 3px solid {{ $school->accent_color ?? 'black' }}; }
        header img { max-height: 64px; max-width: 110px; }
        h1 { font-size: 15pt; margin: 0; }
        h2 { font-size: 10.5pt; margin: 10px 0 4px; }
        .muted { color: dimgray; font-size: 8pt; margin: 0; }
        .provisional { margin: 6px 0; padding: 3px 6px; border: 1px dashed gray; font-size: 8pt; text-align: center; }
        .facts { display: flex; flex-wrap: wrap; gap: 2px 20px; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid silver; padding: 2px 5px; text-align: left; vertical-align: top; }
        tr { break-inside: avoid; }
        .remark { border: 1px solid silver; padding: 5px; min-height: 28px; white-space: pre-line; overflow-wrap: anywhere; }
        .signoff { display: flex; gap: 32px; align-items: flex-end; margin-top: 18px; break-inside: avoid; }
        .line { border-top: 1px solid black; padding-top: 2px; min-width: 200px; }
        .signoff img { max-height: 56px; max-width: 160px; display: block; }
        .watermark { position: fixed; top: 45%; left: 0; right: 0; text-align: center; transform: rotate(-28deg); font-size: 60pt; font-weight: 700; color: gray; opacity: 0.14; }
    </style>
</head>
<body>
    @unless ($signed)
        <div class="watermark">NOT SIGNED</div>
    @endunless
    <header>
        @if ($logo)<img src="{{ $logo }}" alt="">@endif
        <div>
            <h1>{{ $school->name }}</h1>
            <p class="muted">{{ collect([$school->postal_address, $school->contact_phone, $school->contact_email])->filter()->join(' · ') }}</p>
        </div>
    </header>
    <p class="provisional">{{ $both('ui.card.provisional') }}</p>
    <h2>{{ $both('ui.card.title') }}: {{ $data['year'] }}, {{ $both('ui.card.term', ['number' => $data['term']]) }}@if ($data['exam']), {{ $data['exam'] }}@endif</h2>
    <div class="facts">
        <span><strong>{{ $both('ui.card.name') }}:</strong> {{ $data['learner']['name'] }}</span>
        <span><strong>{{ $both('ui.card.admission_no') }}:</strong> {{ $data['learner']['admission_no'] }}</span>
        <span><strong>{{ $both('ui.card.class') }}:</strong> {{ $data['class'] }}</span>
        @if ($data['learner']['upi'])<span><strong>UPI:</strong> {{ $data['learner']['upi'] }}</span>@endif
        @if ($data['learner']['assessment_no'])<span><strong>{{ $both('ui.card.assessment_no') }}:</strong> {{ $data['learner']['assessment_no'] }}</span>@endif
    </div>

    @yield('results')

    <h2>{{ $both('ui.card.teacher_remark') }}</h2>
    <div class="remark">{{ $data['comment'] }}</div>
    <h2>{{ $both('ui.card.head_remark') }}</h2>
    <div class="remark">{{ $headRemark }}</div>

    <div class="signoff">
        <div>
            @if ($signature)<img src="{{ $signature }}" alt="">@endif
            <div class="line">{{ $both('ui.card.head_signature') }}@if ($signedOn) · {{ $signedOn }}@endif</div>
        </div>
        @if ($stamp)<div><img src="{{ $stamp }}" alt=""></div>@endif
        <div class="line">{{ $both('ui.card.parent_signature') }}</div>
    </div>

    <p class="muted">
        @foreach ($data['schemes'] as $scheme)
            {{ $scheme['name'] }} (v{{ $scheme['version'] }}): {{ collect($scheme['bands'])->map(fn ($b) => $b['code'] === $b['label'] ? $b['code'] : $b['code'].' '.$b['label'])->implode(', ') }}.
        @endforeach
    </p>
</body>
</html>
