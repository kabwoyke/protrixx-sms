<?php

declare(strict_types=1);

/*
| Kenya's 47 counties, as published by the Constitution (First Schedule). Reference data, not
| business rules: schools pick one in the onboarding wizard. Sub-counties are free text because
| the list changes and is not yet supplied (see docs/OPEN-QUESTIONS.md).
*/
return [
    'counties' => [
        'Mombasa', 'Kwale', 'Kilifi', 'Tana River', 'Lamu', 'Taita-Taveta', 'Garissa', 'Wajir', 'Mandera', 'Marsabit',
        'Isiolo', 'Meru', 'Tharaka-Nithi', 'Embu', 'Kitui', 'Machakos', 'Makueni', 'Nyandarua', 'Nyeri', 'Kirinyaga',
        'Murang\'a', 'Kiambu', 'Turkana', 'West Pokot', 'Samburu', 'Trans Nzoia', 'Uasin Gishu', 'Elgeyo-Marakwet', 'Nandi', 'Baringo',
        'Laikipia', 'Nakuru', 'Narok', 'Kajiado', 'Kericho', 'Bomet', 'Kakamega', 'Vihiga', 'Bungoma', 'Busia',
        'Siaya', 'Kisumu', 'Homa Bay', 'Migori', 'Kisii', 'Nyamira', 'Nairobi',
    ],

    /*
    | Grades inside each CBC band and the legacy 8-4-4 forms, in order (CLAUDE.md invariants).
    | Which bands a school offers is its own choice; these are only the names and their order.
    | Std 1-8 and KCPE are archive-only and are not classes.
    */
    /* Senior School pathways. Subject combinations are not listed here: none has been supplied. */
    'pathways' => ['stem', 'social_sciences', 'arts_sports'],

    'levels' => [
        'pre_primary' => ['pp1' => 'PP1', 'pp2' => 'PP2'],
        'lower_primary' => ['grade_1' => 'Grade 1', 'grade_2' => 'Grade 2', 'grade_3' => 'Grade 3'],
        'upper_primary' => ['grade_4' => 'Grade 4', 'grade_5' => 'Grade 5', 'grade_6' => 'Grade 6'],
        'junior' => ['grade_7' => 'Grade 7', 'grade_8' => 'Grade 8', 'grade_9' => 'Grade 9'],
        'senior' => ['grade_10' => 'Grade 10', 'grade_11' => 'Grade 11', 'grade_12' => 'Grade 12'],
        'legacy' => ['form_1' => 'Form 1', 'form_2' => 'Form 2', 'form_3' => 'Form 3', 'form_4' => 'Form 4'],
    ],

    /*
    | STUB: categories for the learner "special needs" flags and how a guardian relates to a
    | learner. Generic starting lists, not an official NEMIS code list (see OPEN-QUESTIONS Q30).
    | Stored as keys; labels live in the ui language files.
    */
    'special_needs' => ['visual', 'hearing', 'physical', 'intellectual', 'autism', 'learning', 'speech', 'chronic_illness', 'gifted', 'other'],
    'relationships' => ['mother', 'father', 'guardian', 'grandparent', 'aunt_uncle', 'sibling', 'sponsor', 'other'],
];
