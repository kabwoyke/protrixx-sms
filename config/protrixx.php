<?php

declare(strict_types=1);

return [

    /*
    | Interface languages: code => native name. Every code needs a matching
    | lang/<code>/ directory with the same keys as lang/en/ (enforced by a test).
    */
    'locales' => [
        'en' => 'English',
        'sw' => 'Kiswahili',
    ],

    'locale_cookie' => 'locale',

    /*
    | Stored times are UTC; people see this zone, always through App\Support\Time\Clock.
    */
    'display_timezone' => 'Africa/Nairobi',

    /*
    | How long a support session as a school user lasts before it ends by itself.
    */
    'impersonation_minutes' => 30,

    /*
    | Accent colour shown in the onboarding picker before a school chooses one: the brand's
    | primary-700 token (resources/css/tokens.css), which already passes AA with white text.
    */
    'default_accent' => '#0D6996',

    /*
    | Lang files whose strings are shared with browser code through window i18n
    | (resources/js/i18n.ts). Keep these small: they ship in every page.
    */
    'js_lang_files' => ['js'],

    /*
    | The main domain. Schools live on subdomains of it: {slug}.{central_domain}. The marketing page
    | and the Protrixx console are served on the bare domain only. In development use "localhost"
    | (browsers resolve *.localhost); in production set PROTRIXX_CENTRAL_DOMAIN.
    */
    'central_domain' => env('PROTRIXX_CENTRAL_DOMAIN', 'localhost'),

    /*
    | Slugs a school may not take, because they would shadow product hostnames.
    */
    'reserved_slugs' => [
        'www', 'app', 'api', 'admin', 'platform', 'console', 'mail', 'smtp', 'static', 'assets',
        'cdn', 'status', 'docs', 'help', 'support', 'login', 'auth', 'dashboard', 'portal', 'staging', 'demo-admin',
    ],
];
