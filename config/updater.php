<?php

return [
    'enabled' => env('GITHUB_UPDATE_ENABLED', true),
    'repo'    => env('GITHUB_REPO', 'ludfyrahmanDev/Invoice-App'),
    'branch'  => env('GITHUB_BRANCH', 'main'),
    'token'   => env('GITHUB_TOKEN', null),
];
