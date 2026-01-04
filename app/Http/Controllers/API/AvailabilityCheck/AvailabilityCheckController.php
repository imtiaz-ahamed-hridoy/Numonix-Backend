<?php

namespace App\Http\Controllers\API\AvailabilityCheck;

use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Controller;
use App\Models\{AvailabilityCheck, Product};
use App\Traits\ApiResponse;
use App\Services\Provider\{BokunService, GlobaltixService, ProviderFactory};
use Yajra\DataTables\DataTables;

class AvailabilityCheckController extends Controller
{

    use ApiResponse;

    protected BokunService $bokun;
    protected GlobaltixService $globaltix;

    public function __construct(BokunService $bokun, GlobaltixService $globaltix)
    {
        $this->bokun = $bokun;
        $this->globaltix = $globaltix;
    }

    public function checkAvailability(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|integer',
            'activity_api_id' =>  'sometimes|string',
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'sometimes|date_format:Y-m-d|after_or_equal:start_date',
            // 'pax' => 'required|integer|min:1',
            // 'currency' => 'sometimes|string|size:3',
        ]);

        $product  = Product::find($request->product_id);


        if (!$product) {
            return $this->error('Product not found', 404);
        }

        $activityApiId = $data['activity_api_id'] ?? $product->product_api_id;
        if (empty($activityApiId)) {
            throw ValidationException::withMessages([
                'activity_api_id' => 'activity_api_id is required (either on product or request)'
            ]);
        }

        $startDate = $data['start_date'];
        $endDate = $data['end_date'] ?? $startDate; // default to same day if not provided
        $currency = $data['currency'] ?? 'USD';

        // Get correct provider (Bokun, Globaltix, etc.)
        $providerService = ProviderFactory::make('bokun');

        // Call provider API (now supports Bokun-style availability check)
        $result = $providerService->checkAvailability($activityApiId, $startDate, $endDate, $currency);

        $availabilities = $result['availabilities'] ?? [];
        $rawData = $result['availabilities'] ?? [];

        if (empty($availabilities) && empty($rawData)) {
            return response()->json([
                'status' => true,
                'data' => [
                    'message' => 'No availability found for the given date range.',
                    'availabilities' => [],
                ],
            ]);
        }


        $savedAvailabilities = [];

        // Save all availability results to DB
        foreach ($availabilities as $availability) {
            $saved = AvailabilityCheck::updated([

                'product_id' => $product->id,
                'provider' => $product->platform,
                'available_date' => $availability['date'],
                'start_time' => $availability['start_time'] ?? '00:00:00',
                'end_time' => $availability['end_time'] ?? null,
                'capacity_total' => $availability['availability_count'] ?? 0,
                'capacity_booked' => $availability['capacity_booked'] ?? 0,
                'capacity_reserved' => $availability['capacity_reserved'] ?? 0,
                'unlimited_availability' => $availability['unlimited_availability'] ?? false,
                'sold_out' => $availability['sold_out'] ?? false,
                'min_participants' => $availability['min_participants'] ?? 1,
                'max_participants' => $availability['max_participants'] ?? null,
                'is_closed' => $availability['is_closed'] ?? false,
                'is_active' => $availability['is_active'] ?? true,
                'price' => $product->price['amount'] ?? 0,
                'rates' => $product->price['rates'] ?? null,
                'currency' => $availability['currency'] ?? $currency,
                // 'raw_request' => json_encode([
                //     'start' => $startDate,
                //     'end' => $endDate,
                //     'pax' => $data['pax'],
                //     'currency' => $currency,
                // ]),
                // 'raw_response' => json_encode($availability),
            ]);

            $savedAvailabilities[] = $saved;
        }

        return response()->json([
            'status' => true,
            'data' => [
                'product_id' => $product->id,
                'activity_api_id' => $activityApiId,
                'availabilities' => $availabilities,
                'rawData' => $rawData,
                'databaseData' =>  $savedAvailabilities,
            ],
        ]);
    }
}
