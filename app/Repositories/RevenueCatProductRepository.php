<?php

namespace App\Repositories;

use App\Models\RevenueCatProduct;
use App\Repositories\Interfaces\RevenueCatProductRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Repository implementation for RevenueCat Product data access.
 */
class RevenueCatProductRepository implements RevenueCatProductRepositoryInterface
{
    /**
     * The RevenueCatProduct model instance.
     *
     * @var RevenueCatProduct
     */
    protected RevenueCatProduct $model;

    /**
     * Create a new repository instance.
     *
     * @param  RevenueCatProduct  $model
     */
    public function __construct(RevenueCatProduct $model)
    {
        $this->model = $model;
    }

    /**
     * Get all RevenueCat Product records.
     *
     * @return Collection<int, RevenueCatProduct>
     */
    public function all(): Collection
    {
        return $this->model->all();
    }

    /**
     * Find a RevenueCat Product record by its ID.
     *
     * @param  int  $id
     * @return RevenueCatProduct|null
     */
    public function findById(int $id): ?RevenueCatProduct
    {
        return $this->model->find($id);
    }

    /**
     * Find a RevenueCat Product record by ID or throw an exception.
     *
     * @param  int  $id
     * @return RevenueCatProduct
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public function findOrFail(int $id): RevenueCatProduct
    {
        return $this->model->findOrFail($id);
    }

    /**
     * Create a new RevenueCat Product record.
     *
     * @param  array  $data
     * @return RevenueCatProduct
     */
    public function create(array $data): RevenueCatProduct
    {
        return $this->model->create($data);
    }

    /**
     * Update an existing RevenueCat Product record.
     *
     * @param  RevenueCatProduct  $model
     * @param  array  $data
     * @return bool
     */
    public function update(RevenueCatProduct $model, array $data): bool
    {
        return $model->update($data);
    }

    /**
     * Delete a RevenueCat Product record.
     *
     * @param  RevenueCatProduct  $model
     * @return bool|null
     */
    public function delete(RevenueCatProduct $model): ?bool
    {
        return $model->delete();
    }

    /**
     * Map a RevenueCat entitlement ID to the internal tier string.
     *
     * Delegates to the model's static method which uses cached mappings
     * with hardcoded fallbacks.
     *
     * @param  string  $entitlementId
     * @return string
     */
    public function entitlementToTier(string $entitlementId): string
    {
        return RevenueCatProduct::entitlementToTier($entitlementId);
    }

    /**
     * Get the hierarchy rank for a given tier.
     *
     * Delegates to the model's static method which uses cached mappings.
     * A higher rank means more access. Returns 0 for unknown tiers.
     *
     * @param  string  $tier
     * @return int
     */
    public function tierRank(string $tier): int
    {
        return RevenueCatProduct::tierRank($tier);
    }
}
