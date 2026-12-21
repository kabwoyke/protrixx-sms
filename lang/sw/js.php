<?php

declare(strict_types=1);

// Swahili strings are a first draft and need native-speaker review (docs/OPEN-QUESTIONS.md).
return [
    'sync' => [
        'pending' => 'Inasubiri kusawazisha',
        'synced' => 'Imesawazishwa',
        'failed' => 'Haikuweza kusawazisha. Tutajaribu tena.',
        'saved_locally' => 'Imehifadhiwa kwenye kifaa hiki. Itasawazishwa ukiwa mtandaoni.',
    ],
    'marks' => [
        'waiting' => 'Imehifadhiwa kwenye kifaa. Zinazosubiri kutumwa: :number',
        'signed_out' => 'Umetoka. Ingia tena kwenye kichupo kingine. Zinazosubiri: :number',
        'no_access' => 'Huna tena ruhusa ya orodha hii.',
        'refused' => 'Haikuhifadhiwa (:value). :why',
        'sign_out_warning' => 'Alama :number hazijatumwa na zitapotea. Utoke hata hivyo?',
        'problems' => [
            'invalid_score' => 'Si alama.',
            'out_of_range' => 'Zaidi ya :number.',
            'unknown_level' => 'Si kiwango.',
            'unknown_band' => 'Si kiwango.',
            'closed' => 'Alama zilikuwa zimeshawasilishwa.',
            'not_on_list' => 'Hayuko tena kwenye orodha.',
            'wrong_kind' => 'Tathmini hii inahitaji aina nyingine ya ingizo.',
            'absent_with_value' => 'Asiyekuwepo hana alama.',
            'exempt_with_value' => 'Mwanafunzi aliyesamehewa hana alama.',
            'key_reused' => 'Tafadhali andika tena.',
            'invalid_total' => 'Tafadhali pakia ukurasa upya.',
            'invalid_scheme' => 'Tafadhali pakia ukurasa upya.',
        ],
    ],
    'common' => [
        'retry' => 'Jaribu tena',
    ],
];
