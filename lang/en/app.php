<?php

declare(strict_types=1);

/** Signed-in app shell: sidebar, top bar, search, notifications, JSON errors. */
return [
    'sidebar' => [
        'label' => 'Sidebar',
        'status' => 'Collection status',
        'health' => 'Collection health',
        'healthValue' => '{value}% healthy',
        'allWatered' => 'All watered',
        'thirsty' => [
            'one' => '{count} needs watering',
            'other' => '{count} need watering',
        ],
        'total' => [
            'one' => '{count} specimen',
            'other' => '{count} specimens',
        ],
        'nav' => 'App sections',
        'home' => 'Home page',
        'admin' => 'Administration',
    ],
    'topbar' => [
        'back' => 'Back',
        'searchLabel' => 'Search specimens',
        'searchPlaceholder' => 'Search your greenhouse (tree, style, pot)...',
        'searchResults' => 'Matching specimens',
    ],
    'notifications' => [
        'label' => 'Notifications',
        'labelUnread' => 'Notifications ({count} new)',
        'title' => 'Notifications',
        'readAll' => 'Mark all as read',
        'empty' => 'No notifications. They show up here when a tree needs water or a wire check, or a new sekki season begins.',
        'markRead' => 'Mark as read: {title}',
        'openSchedule' => 'Open schedule',
        'readAllDone' => 'All marked as read.',
        'readDone' => 'Marked as read.',
        'critical' => [
            'title' => 'Critical moisture: {name}',
            'text' => '{moisture}%: {alert}. Give it an immersion bath.',
        ],
        'attention' => [
            'title' => '{name} needs attention',
            'text' => '{alert} (moisture {moisture}%).',
        ],
        'wire' => [
            'title' => 'Wire check: {name}',
            'text' => '{care}. Make sure the wire is not biting into the bark.',
        ],
        'tasks' => [
            'title' => [
                'one' => 'Today: {count} task to do',
                'other' => 'Today: {count} tasks to do',
            ],
            'text' => 'Most urgent: {task}.',
        ],
        'tasksDone' => [
            'title' => 'All of today\'s tasks are done',
            'text' => 'Nothing left to do today.',
        ],
        'sekki' => [
            'title' => 'New sekki: {romaji} ({kanji})',
            'text' => '{name}: {blurb}',
        ],
        'when' => [
            'urgent' => 'urgent',
            'today' => 'today',
            'thisWeek' => 'this week',
            'soon' => 'soon',
            'season' => 'this season',
        ],
    ],
    'errors' => [
        'database' => 'The database is not responding right now. Try again in a moment.',
        'server' => 'Something went wrong on the server. Try again in a moment.',
    ],
    'js' => [
        'notifications' => [
            'label' => 'Notifications',
            'labelUnread' => 'Notifications ({count} new)',
        ],
        'search' => [
            'loading' => 'Searching your collection…',
            'empty' => 'No specimens match “{query}”.',
            'all' => 'Show all results',
            'partial' => [
                'one' => '{shown} of {count} specimen',
                'other' => '{shown} of {count} specimens',
            ],
            'total' => [
                'one' => '{count} specimen',
                'other' => '{count} specimens',
            ],
            'found' => [
                'one' => 'Found {count} specimen. Press the down arrow to pick it.',
                'other' => 'Found {count} specimens. Press the down arrow to pick one.',
            ],
            'offline' => 'No connection to the server.',
            'tooMany' => 'Too many searches in a short time. Wait a moment.',
            'badResponse' => 'The server did not respond properly. Try again in a moment.',
            'retry' => 'Try again',
            'retryHint' => '{message} You can try again.',
        ],
    ],
];
