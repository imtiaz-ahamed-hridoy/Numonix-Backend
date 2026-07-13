<?php

namespace App\Repositories\Interfaces;

use App\Models\RevenueCatProduct;
use Illuminate\Database\Eloquent\Collection;

/**
 * Repository interface for RevenueCat Product data access.
 */
interface RevenueCatProductRepositoryInterface
{
    /**
     * Get all RevenueCat Product records.
     *
     * @return Collection<int, RevenueCatProduct>
     */
    public function all(): Collection;

    /**
     * Find a RevenueCat Product record by its ID.
     *
     * @param  int  $id
     * @return RevenueCatProduct|null
     */
    public function findById(int $id): ?RevenueCatProduct;

    /**
     * Find a RevenueCat Product record by ID or throw an exception.
     *
     * @param  int  $id
     * @return RevenueCatProduct
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function findOrFail(int $id): RevenueCatProduct;

    /**
     * Create a new RevenueCat Product record.
     *
     * @param  array  $data
     * @return RevenueCatProduct
     */
    public function create(array $data): RevenueCatProduct;

    /**
     * Update an existing RevenueCat Product record.
     *
     * @param  RevenueCatProduct  $model
     * @param  array  $data
     * @return bool
     */
    public function update(RevenueCatProduct $model, array $data): bool;

    /**
     * Delete a RevenueCat Product record.
     *
     * @param  RevenueCatProduct  $model
     * @return bool|null
     */
    public function delete(RevenueCatProduct $model): ?bool;

    /**
     * Map a RevenueCat entitlement ID to the internal tier string.
     *
     * @param  string  $entitlementId
     * @return string
     */
    public function entitlementToTier(string $entitlementId): string;

    /**
     * Get the hierarchy rank for a given tier.
     *
     * @param  string  $tier
     * @return int
     */
    public function tierRank(string $tier): int;
}
