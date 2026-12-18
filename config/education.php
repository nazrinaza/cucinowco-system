<?php

// Home page "Education" section, shown just before the Thursina profile experience.
// Paste a full YouTube link (watch, youtu.be, shorts or embed) or the 11-character video ID.
// Videos without a valid link are skipped; with none at all, the section is hidden.
return [
    'eyebrow' => 'Meet the machines',
    'heading' => 'Say hi to the crew<br>behind every carpet job.',
    'lead' => 'Three quick (and slightly silly) clips about the machines we bring to every carpet clean. Press play and say hello.',
    'videos' => [
        [
            'youtube' => 'https://youtube.com/shorts/khECXfUMSWk',
            'title' => 'The Vacuum',
            'summary' => 'Always first in the door. It eats the dust before anything gets wet.',
        ],
        [
            'youtube' => 'https://youtube.com/shorts/fs8xWBdJtGw',
            'title' => 'The Scrubber',
            'summary' => 'Round and round it goes, working loose the dirt that hides deep down.',
        ],
        [
            'youtube' => 'https://youtube.com/shorts/D9s1Ze34uQA',
            'title' => 'The Extractor',
            'summary' => 'Washes the carpet, then slurps all the dirty water back out. Gross, but satisfying.',
        ],
    ],
];
