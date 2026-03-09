<?php

return [
    'utility' => [
        'handle' => 'translation-manager',
        'title' => 'Translation Manager',
        'nav_title' => 'Translations',
        'icon' => 'cache',
        'description' => 'Manage Laravel language files from the Control Panel.',
    ],

    'features' => [
        'sync_missing' => true,
        'backup' => true,
        'git_auto_commit' => false,
        'refresh_caches' => true,
        'invalidate_opcache' => true,
    ],

    'paths' => [
        'lang' => lang_path(),
    ],

    'formats' => [
        'php',
    ],

    'sorting' => [
        'enabled' => true,
    ],
];
