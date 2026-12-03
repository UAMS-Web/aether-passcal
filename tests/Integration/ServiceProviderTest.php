<?php

declare(strict_types=1);

use Statamic\Facades\Addon;
use UAMSWeb\Aether\Passcal\ServiceProvider;
use UAMSWeb\Aether\Passcal\Tags\Passcal;

/**
 * The add-on boots inside a minimal Statamic.
 *
 * @command  vendor/bin/pest tests/Integration/ServiceProviderTest.php
 */
it('is discovered by Statamic as an add-on', function (): void {
    // Expect the add-on among those Statamic booted
    expect(Addon::all()->map->package()->all())->toContain('uams-web/aether-passcal');
});

it('publishes its config file under the tag the README names', function (): void {
    // Read the paths published under the config tag
    $paths = ServiceProvider::pathsToPublish(null, 'aether-passcal-config');

    // Expect the package config to publish to the app's config directory
    expect(array_map(realpath(...), array_keys($paths)))->toBe([realpath(__DIR__.'/../../config/aether-passcal.php')])
        ->and(array_values($paths))->toBe([config_path('aether-passcal.php')]);
});

it('registers the tag under the passcal handle', function (): void {
    // Expect Statamic to resolve the handle to the add-on's tag class
    expect(app('statamic.tags')->get('passcal'))->toBe(Passcal::class);
});

it('merges its settings under the aether-passcal key', function (): void {
    expect(config('aether-passcal'))->toBe(['base_url' => 'https://calendar.uams.edu', 'cache_ttl' => 300]);
});
