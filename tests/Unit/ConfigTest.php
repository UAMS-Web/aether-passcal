<?php

declare(strict_types=1);

use Illuminate\Support\Env;

/**
 * The settings file keeps the environment variable names and defaults a site's
 * `.env` already uses.
 *
 * @command  vendor/bin/pest tests/Unit/ConfigTest.php
 */

/**
 * The settings file, evaluated afresh.
 *
 * @return array{base_url: mixed, cache_ttl: mixed} The settings by name.
 */
function passcalSettings(): array
{
    /** @var array{base_url: mixed, cache_ttl: mixed} */
    return require dirname(__DIR__, 2).'/config/aether-passcal.php';
}

afterEach(function (): void {
    // Drop the variables a test set, so no other test reads them
    Env::getRepository()->clear('PASSCAL_BASE_URL');
    Env::getRepository()->clear('PASSCAL_CACHE_TTL');
});

it('defaults to the UAMS calendar and a five-minute cache', function (): void {
    expect(passcalSettings())->toBe(['base_url' => 'https://calendar.uams.edu', 'cache_ttl' => 300]);
});

it('reads the instance and the cache lifetime from the environment', function (): void {
    // Set both variables
    Env::getRepository()->set('PASSCAL_BASE_URL', 'https://calendar.example.test');
    Env::getRepository()->set('PASSCAL_CACHE_TTL', '60');

    // Expect the settings to follow them
    expect(passcalSettings())->toBe(['base_url' => 'https://calendar.example.test', 'cache_ttl' => '60']);
});
