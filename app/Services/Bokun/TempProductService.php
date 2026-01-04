<?php

namespace App\Services\Bokun;


use Illuminate\Support\Facades\Log;
use App\Services\Bokun\BokunApiService;
use App\Models\{Product, TempProduct};

class TempProductService
{
    public function __construct(protected BokunApiService $bokunApiService) {}



    public function fetchAndStore(array $params): array
    {
        try {
            // -------------------------------
            // 1. Extract API Params
            // -------------------------------
            $language = $params['language'] ?? 'EN';
            $currency = $params['currency'] ?? 'USD';
            $page     = (int) ($params['page'] ?? 1);
            $pageSize = (int) ($params['size'] ?? 10);

            // -------------------------------
            // 2. Search Filters (Request Body)
            // -------------------------------
            $filters = [
                'text'  => $params['textSearch'] ?? '',
                'start' => $params['startDateFilter'] ?? '',
                'end'   => $params['endDateFilter'] ?? $params['startDateFilter'] ?? '',
            ];

            // -------------------------------
            // 3. Call Bokun API
            // -------------------------------
            $activities = $this->bokunApiService->getAllActivities(
                $language,
                $currency,
                $page,
                $pageSize,
                $filters
            );

            if (empty($activities['items'])) {
                return [
                    'status'  => true,
                    'created' => 0,
                    'skipped' => 0,
                    'total'   => 0,
                    'message' => 'No activities found.'
                ];
            }

            // -------------------------------
            // 4. Metrics
            // -------------------------------
            $created = 0;
            $skipped = 0;

            // -------------------------------
            // 5. Persist Data
            // -------------------------------
            foreach ($activities['items'] as $item) {

                if (empty($item['id'])) {
                    $skipped++;
                    continue;
                }

                if (Product::where('product_api_id', $item['id'])->exists()) {
                    $skipped++;
                    continue;
                }

                TempProduct::updateOrCreate(
                    ['product_api_id' => $item['id']], // unique key
                    [
                        'api_platform' => 'Bokun',
                        'title'        => $item['title'] ?? null,
                        'slug'         => $item['slug'] ?? null,
                        'vendor_name'  => $item['vendor']['title'] ?? null,
                        'price'        => $item['price'] ?? 0,
                        'rating'       => $item['rating'] ?? 0,
                        'review_count' => $item['reviewCount'] ?? 0,
                        'city'         => $item['googlePlace']['city'] ?? 'N/A',
                        'thumbnail'    => $item['keyPhoto']['originalUrl'] ?? null,
                        'raw_data'     => $item,
                        'status'       => 'INACTIVE',
                    ]
                );

                $created++;
            }

            // -------------------------------
            // 6. Return Metrics
            // -------------------------------
            return [
                'status'  => true,
                'created' => $created,
                'skipped' => $skipped,
                'total'   => count($activities['items']),
                'message' => "Import completed successfully. {$created} stored, {$skipped} skipped."
            ];
        } catch (\Throwable $e) {

            Log::error('TempProductService::fetchAndStore failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'status'  => false,
                'message' => 'Import failed. Check logs for details.'
            ];
        }
    }




    public function fetchActivityDetails(int|string $id, string $language = 'EN', string $currency = 'ISK'): array
    {
        try {
            return $this->bokunApiService->getActivity($id, $language, $currency);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function fetchActivityAvailability(int|string $id, string $start, string $end): array
    {
        try {
            return $this->bokunApiService->getAvailableDates($id, $start, $end);
        } catch (\Throwable $e) {
            return [];
        }
    }
}
