<?php

declare(strict_types=1);

return [
    'errors' => [
        'invalid_credentials' => 'Those details do not match an account at this school. Check them and try again.',
        'two_factor_required' => 'Enter the 6-digit code from your authenticator app, or a recovery code.',
        'validation_failed' => 'Some of the information sent is not valid. Check the listed fields and try again.',
        'unauthenticated' => 'You are not signed in. Sign in and try again.',
        'forbidden' => 'You do not have permission to do this.',
        'not_found' => 'We could not find what you asked for.',
        'method_not_allowed' => 'This action is not supported on this address.',
        'bad_request' => 'The request could not be understood. Check it and try again.',
        'conflict' => 'This conflicts with the current state. Refresh and try again.',
        'session_expired' => 'Your session has expired. Reload and try again.',
        'unprocessable' => 'The request could not be processed.',
        'too_many_requests' => 'Too many requests. Wait a moment and try again.',
        'service_unavailable' => 'The service is briefly unavailable. Try again shortly.',
        'http_error' => 'The request could not be completed.',
        'server_error' => 'Something went wrong on our side. Try again, and contact support with the request id if it continues.',
    ],
];
