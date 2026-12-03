<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Ruvelo\Consent\Http\Controllers\RecordConsent;

$path = config('consent.route.path', 'consent');

Route::middleware((array) config('consent.route.middleware', ['web']))
    ->post(is_string($path) && $path !== '' ? $path : 'consent', RecordConsent::class)
    ->name('consent.store');
