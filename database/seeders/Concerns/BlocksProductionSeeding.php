<?php

namespace Database\Seeders\Concerns;

/**
 * BlocksProductionSeeding
 * -----------------------
 * Prevents destructive or test seeders from ever running in production
 * (e.g. via accidental `db:seed --force`), protecting live lesson content.
 */
trait BlocksProductionSeeding
{
    protected function guardProduction(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException(
                'Database seeding is BLOCKED in production. Take a SiteGround backup first and deploy migrations via deploy.sh only.'
            );
        }
    }
}
