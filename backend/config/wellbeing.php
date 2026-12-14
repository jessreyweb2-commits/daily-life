<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Adaptive Mood Questions (E03)
    |--------------------------------------------------------------------------
    |
    | Curated reflective prompts selected by mood state and local time of day.
    |
    */
    'adaptive_questions' => [
        'great' => [
            'morning' => [
                'What is fueling your momentum this morning, and how can you carry it into one meaningful priority?',
                'Who or what contributed to starting today on a high note?',
            ],
            'afternoon' => [
                'What part of today has felt most energizing so far, and why did it click?',
                'How can you protect this steady focus for the rest of the afternoon?',
            ],
            'evening' => [
                'What win or bright moment from today do you want to remember?',
                'What habits helped you feel your best today?',
            ],
        ],
        'good' => [
            'morning' => [
                'What would make today feel balanced and satisfying by tonight?',
                'Which single task deserves your calmest attention first?',
            ],
            'afternoon' => [
                'What has gone smoothly today, and is there anything small to adjust before evening?',
                'Where do you feel most grounded right now?',
            ],
            'evening' => [
                'What went well today that deserves quiet appreciation?',
                'What helped keep your pace steady today?',
            ],
        ],
        'okay' => [
            'morning' => [
                'What is one gentle step that would make this morning feel lighter?',
                'If today stays simple, what matters most to finish?',
            ],
            'afternoon' => [
                'What does your energy need right now: movement, water, focus, or a short pause?',
                'What is one small win within reach in the next hour?',
            ],
            'evening' => [
                'What felt neutral or heavy today, and what can you set down until tomorrow?',
                'What small comfort would help you unwind tonight?',
            ],
        ],
        'low' => [
            'morning' => [
                'What is the kindest expectation you can set for yourself this morning?',
                'Which non-essential demand can you postpone so you have breathing room?',
            ],
            'afternoon' => [
                'What might be draining your energy right now, and what is one tiny reset you can take?',
                'Who or what usually brings a bit of steadiness on slower days?',
            ],
            'evening' => [
                'What felt hardest today, and what can you forgive yourself for leaving unfinished?',
                'What would help your body and mind rest more easily tonight?',
            ],
        ],
        'stressed' => [
            'morning' => [
                'Which single concern is loudest right now, and what is one concrete step under your control?',
                'What can you simplify or delegate before the day gets busy?',
            ],
            'afternoon' => [
                'If you pause for three slow breaths, what actually needs attention right now versus later?',
                'What boundary would relieve the most pressure over the next two hours?',
            ],
            'evening' => [
                'What tension from today is ready to be written down so you do not carry it into sleep?',
                'What helped you cope today, even in a small way?',
            ],
        ],
    ],
];
