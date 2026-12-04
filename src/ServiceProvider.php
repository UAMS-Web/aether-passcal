<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Passcal;

use Statamic\Providers\AddonServiceProvider;

/**
 * Service provider for the add-on.
 *
 * The host application discovers it through `extra.laravel.providers` in
 * `composer.json`. Statamic registers the tags under `src/Tags` and merges and
 * publishes `config/aether-passcal.php` on its own.
 */
class ServiceProvider extends AddonServiceProvider
{
    /**
     * Boot the add-on once Statamic has booted.
     */
    public function bootAddon(): void
    {
        // Register the add-on's behavior here
    }
}
