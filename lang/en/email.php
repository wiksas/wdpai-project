<?php

declare(strict_types=1);

// Emails (App\Service\EmailTemplate): address confirmation and watering reminder.
return [
    'signature' => 'KOMOREBI, a bonsai keeper’s journal',
    'verification' => [
        'subject' => 'Confirm your email address for KOMOREBI',
        'title' => 'Confirm your email address',
        'preheader' => 'One click and you can log in. The link works for 24 hours.',
        'intro' => 'Hi {name}, thanks for creating an account. Your login is {login}. Confirm your email address to log in.',
        'button' => 'Confirm email address',
        'expiry' => 'The link works for 24 hours and can be used once.',
        'fallback' => 'If the button does not work, copy this address:',
        'ignore' => 'If you did not create this account, ignore this message.',
    ],
    'watering' => [
        'subject' => 'Your trees need watering | KOMOREBI',
        'title' => [
            'one' => '{count} tree needs water today',
            'other' => '{count} trees need water today',
        ],
        'intro' => 'Hi {name}, check the soil with your finger before watering. Then log the watering to keep the tree’s status and schedule up to date.',
        'moisture' => 'soil moisture',
        'button' => 'Log watering',
        'footer' => 'This reminder arrives in the morning, only when a tree in your collection needs water.',
    ],
];
