<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('ui.id_card.title') }}</title>
    <style>
        body { margin: 0; font-family: system-ui, sans-serif; color: black; }
        .cards { display: flex; flex-wrap: wrap; gap: {{ $sheet ? '4mm' : '0' }}; }
        .card { width: 85.6mm; height: 53.9mm; box-sizing: border-box; overflow: hidden; break-inside: avoid; display: flex; flex-direction: column;
            {{ $sheet ? 'border: 1px dashed gray;' : '' }} }
        .band { display: flex; align-items: center; gap: 2mm; padding: 2mm 3mm; border-bottom: 1mm solid {{ $school->accent_color ?? 'black' }}; }
        .band img { max-height: 9mm; max-width: 16mm; }
        .school { font-size: 9pt; font-weight: 700; margin: 0; }
        .kind { font-size: 6.5pt; margin: 0; color: dimgray; }
        .body { display: flex; gap: 3mm; padding: 3mm; flex: 1; }
        .photo { width: 21mm; height: 28mm; object-fit: cover; border: 1px solid silver; box-sizing: border-box; }
        .none { display: flex; align-items: center; justify-content: center; font-size: 6.5pt; color: dimgray; text-align: center; }
        .details { flex: 1; min-width: 0; font-size: 7.5pt; }
        .name { font-size: 10pt; font-weight: 700; margin: 0 0 2mm; overflow-wrap: anywhere; }
        .details p { margin: 0 0 1mm; }
        .qr { width: 17mm; align-self: flex-end; text-align: center; font-size: 5pt; }
        .qr img { width: 17mm; height: 17mm; }
    </style>
</head>
<body>
    <div class="cards">
        @foreach ($cards as $card)
            <div class="card">
                <div class="band">
                    @if ($logo)<img src="{{ $logo }}" alt="">@endif
                    <div>
                        <p class="school">{{ $school->name }}</p>
                        <p class="kind">{{ __('ui.id_card.title') }}</p>
                    </div>
                </div>
                <div class="body">
                    @if ($card['photo'])
                        <img class="photo" src="{{ $card['photo'] }}" alt="">
                    @else
                        <div class="photo none">{{ __('ui.id_card.no_photo') }}</div>
                    @endif
                    <div class="details">
                        <p class="name">{{ $card['name'] }}</p>
                        <p>{{ __('ui.id_card.admission_no') }} <strong>{{ $card['admissionNo'] }}</strong></p>
                        @if ($card['class'])<p>{{ __('ui.id_card.class') }} <strong>{{ $card['class'] }}</strong></p>@endif
                    </div>
                    <div class="qr"><img src="{{ $card['qr'] }}" alt="{{ __('ui.id_card.scan') }}"></div>
                </div>
            </div>
        @endforeach
    </div>
</body>
</html>
