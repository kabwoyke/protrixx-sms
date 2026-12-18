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
    | Lang files whose strings are shared with browser code through window i18n
    | (resources/js/i18n.ts). Keep these small: they ship in every page.
    */
    'js_lang_files' => ['js'],

];
