<?php

declare(strict_types=1);

return [
    'skip_to_content' => 'Skip to main content',
    'nav' => [
        'label' => 'Main navigation',
        'home' => 'Home',
    ],
    'theme' => [
        'toggle' => 'Change colour theme',
        'light' => 'Light',
        'dark' => 'Dark',
        'system' => 'System',
    ],
    'offline' => [
        'banner' => 'You are offline. Actions that need a connection are unavailable until you reconnect.',
    ],
    'menu' => [
        'open' => 'Open menu',
        'close' => 'Close menu',
    ],
    'footer' => '© :year :company. Built for Kenyan schools.',
    'home' => [
        'title' => 'Welcome to Protrixx SMS',
        'tagline' => 'One simple place to run your school: learners, marks, fees and parents.',
        'cta' => 'See what is coming',
        'modules_title' => 'What is coming',
        'modules_intro' => 'We are building these step by step. Nothing here is live yet.',
        'soon' => 'Coming soon',
        'modules' => [
            'learners' => ['title' => 'Learners', 'text' => 'Admissions, records, guardians and class lists in one place.'],
            'curriculum' => ['title' => 'Curriculum', 'text' => 'CBC learning areas and pathways, plus the 8-4-4 subjects still in use.'],
            'assessment' => ['title' => 'Assessment', 'text' => 'Enter marks and performance levels, even when the network is poor.'],
            'reports' => ['title' => 'Report cards', 'text' => 'Print clean report cards for a whole class in minutes.'],
            'fees' => ['title' => 'Fees and M-Pesa', 'text' => 'Invoices, payments and balances that reconcile with your paybill.'],
            'messages' => ['title' => 'Messages', 'text' => 'Reach parents by SMS and notices, with attendance alerts.'],
        ],
    ],
    'language' => [
        'label' => 'Language',
    ],
    'probes' => [
        'heading' => 'Isolation probes (test harness)',
        'title_label' => 'Title',
        'add' => 'Add',
        'remove' => 'Remove',
        'empty' => 'No probes yet.',
    ],
    'back_home' => 'Back to home',
    'errors' => [
        '403' => ['title' => 'Not allowed', 'message' => 'You do not have permission to open this page.'],
        '404' => ['title' => 'Page not found', 'message' => 'The page you are looking for does not exist or has moved.'],
        '419' => ['title' => 'Session expired', 'message' => 'This page was open for too long. Reload it and try again.'],
        '429' => ['title' => 'Too many requests', 'message' => 'Please wait a moment and try again.'],
        '500' => ['title' => 'Something went wrong', 'message' => 'The problem is on our side. Please try again shortly.'],
        '503' => ['title' => 'Temporarily unavailable', 'message' => 'We are doing maintenance. Please come back in a few minutes.'],
    ],
];
