<?php

declare(strict_types=1);

// Strings used by browser code (offline islands). Shared via <x-i18n-data /> and resources/js/i18n.ts.
return [
    'sync' => [
        'pending' => 'Waiting to sync',
        'synced' => 'Synced',
        'failed' => 'Could not sync. We will try again.',
        'saved_locally' => 'Saved on this device. It will sync when you are online.',
    ],
    'marks' => [
        'waiting' => 'Saved on this device. Waiting to send: :number',
        'signed_out' => 'You are signed out. Sign in again in another tab. Waiting to send: :number',
        'no_access' => 'You no longer have access to this list.',
        'refused' => 'Not saved (:value). :why',
        'sign_out_warning' => ':number mark(s) have not been sent and will be lost. Sign out anyway?',
        'problems' => [
            'invalid_score' => 'Not a mark.',
            'out_of_range' => 'More than :number.',
            'unknown_level' => 'Not a level.',
            'unknown_band' => 'Not a level.',
            'closed' => 'The marks were already submitted.',
            'not_on_list' => 'No longer on this list.',
            'wrong_kind' => 'This assessment takes a different kind of entry.',
            'absent_with_value' => 'An absent learner has no mark.',
            'exempt_with_value' => 'An exempt learner has no mark.',
            'key_reused' => 'Please type it again.',
            'invalid_total' => 'Please reload the page.',
            'invalid_scheme' => 'Please reload the page.',
        ],
    ],
    'common' => [
        'retry' => 'Retry',
    ],
];
