<?php

namespace App\Http\Controllers\Web\Backend\Product;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\{BarcodeType, Keyword, price, CancellationPolicyDetail, CancellationPolicy, Categories, Image, Video, Location, Product, TempProduct, Vendor};
use App\Services\Bokun\{BokunApiService, TempProductService};
use App\Services\Provider\BokunService;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TempProductController extends Controller
{
    protected TempProductService $tempProductService;
    protected BokunService $BokunService;

    public function __construct()
    {
        $this->tempProductService = new TempProductService(new BokunApiService);
        $this->BokunService = new BokunService;
    }

    // Route for DataTable AJAX
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $products = TempProduct::orderBy('id', 'desc')->get();

            return DataTables::of($products)
                ->addColumn('checkbox', function ($products) {
                    return '<input type="checkbox" class="row-checkbox" value="' . $products->product_api_id . '">';
                })
                ->addIndexColumn()
                ->addColumn('thumbnail', function ($row) {
                    $url = $row->thumbnail ?: asset('frontend/default-avatar-profile.jpg');
                    return '<img src="' . $url . '" width="50" height="50" style="object-fit:cover;border-radius:6px;">';
                })
                ->addColumn('action', function ($row) {
                    return '
                <div class="btn-group">
                    <button onclick="viewProduct(' . $row->id . ', event)" class="btn btn-sm btn-primary">
                        <i class="fe fe-eye"></i>
                    </button>
                    <button onclick="showDeleteConfirm(' . $row->id . ')" class="btn btn-sm btn-danger">
                        <i class="fe fe-trash"></i>
                    </button>
                </div>';
                })
                ->rawColumns(['checkbox', 'thumbnail', 'action'])
                ->make(true);
        }

        return view('backend.layouts.tempProduct.index');
    }

    // Route for AJAX modal view
    public function show($id)
    {
        try {
            $product = TempProduct::findOrFail($id);
            $fulldetails = $this->BokunService->getFullProductData($product->product_api_id);

            return response()->json([
                'product' => $product,
                'fulldetails' => $fulldetails,
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching product details: ' . $e->getMessage());
            return response()->json([
                'error' => 'Failed to fetch product details'
            ], 500);
        }
    }


    public function search(Request $request)
    {
        try {

            $validated = $request->validate([
                'page'             => 'required|integer|min:1',
                'size'             => 'required|integer|min:1|max:100',
                'textSearch'       => 'nullable|string|max:255',
                'startDateFilter'  => 'nullable|date',
                'endDateFilter'    => 'nullable|date|after_or_equal:startDateFilter',
                'language'         => 'nullable|string|max:5',
                'currency'         => 'nullable|string|max:5',
            ]);

            // Execute service and capture result
            $result = $this->tempProductService->fetchAndStore($validated);

            return response()->json([
                'success' => $result['status'],
                'message' => $result['message'] ?? 'Operation completed.',
                'data'    => [
                    'created' => $result['created'] ?? 0,
                    'skipped' => $result['skipped'] ?? 0,
                    'total'   => $result['total'] ?? 0,
                ]
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {

            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors'  => $e->errors()
            ], 422);
        } catch (\Throwable $e) {

            Log::error('Product search failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Internal server error. Please try again later.'
            ], 500);
        }
    }


    public function bulkImport(Request $request)
    {
        try {
            $request->validate([
                'ids' => 'required|array|min:1',
                'ids.*' => 'required|string',
            ]);

            $importedCount = 0;
            $skippedCount = 0;
            $errors = [];

            DB::beginTransaction();

            try {
                $items = TempProduct::whereIn('product_api_id', $request->ids)->get();

                if ($items->isEmpty()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No matching products found to import.'
                    ], 404);
                }

                foreach ($items as $item) {
                    try {
                        // Check if product already exists
                        if (Product::where('product_api_id', $item->product_api_id)->exists()) {
                            $skippedCount++;
                            continue;
                        }

                        // Fetch API data for this item
                        $apiData = $this->BokunService->getFullProductData($item->product_api_id);

                        if (!isset($apiData['data'])) {
                            $errors[] = "Failed to fetch API data for product: {$item->product_api_id}";
                            continue;
                        }

                        // Vendor data import
                        $vendorData = [
                            'name' => $apiData['data']['vendor']['name'] ?? 'Unknown Vendor',
                            'currency' => $apiData['data']['vendor']['currency'] ?? 'USD',
                            'rating' => $apiData['data']['vendor']['rating'] ?? 0,
                            'reviews' => $apiData['data']['vendor']['reviews'] ?? 0,
                            'link' => $apiData['data']['vendor']['link'] ?? null,
                        ];

                        $vendor = Vendor::firstOrCreate(
                            ['name' => $vendorData['name']],
                            $vendorData
                        );

                        // Barcode data import
                        $barcodeData = [
                            'name' => $apiData['data']['barcode_type'] ?? 'Standard',
                        ];

                        $barcode = BarcodeType::firstOrCreate($barcodeData);

                        // Category data import
                        if (empty($apiData['data']['product_category'])) {
                            $errors[] = "No category for product: {$item->product_api_id}";
                            continue;
                        }

                        $categoryName = $apiData['data']['product_category'];
                        $category = Categories::firstOrCreate(
                            ['name' => $categoryName],
                            [
                                'slug' => Str::slug($categoryName),
                                'type' => 'product',
                                'status' => 1,
                                'parent_category_id' => null,
                            ]
                        );

                        // Merge TempProduct data with API data
                        $slug = Str::slug($apiData['data']['title'] ?? "product-{$item->product_api_id}");

                        // Make slug unique
                        $originalSlug = $slug;
                        $counter = 1;
                        while (Product::where('slug', $slug)->exists()) {
                            $slug = $originalSlug . '-' . $counter;
                            $counter++;
                        }

                        $productData = [
                            'product_api_id' => $item->product_api_id,
                            'platform' => $item->platform ?? 'bokun',
                            'vendor_id' => $vendor->id,
                            'barcode_type_id' => $barcode->id,
                            'category_id' => $category->id,
                            'title' => $item->title ?? $apiData['data']['title'] ?? 'Untitled Product',
                            'description' => $item->description ?? $apiData['data']['description'] ?? null,
                            'thumbnail' => $item->thumbnail ?? $apiData['data']['thumbnail'] ?? null,
                            'duration' => $item->duration ?? $apiData['data']['features']['Duration'] ?? null,
                            'durationType' => in_array($apiData['data']['features']['DurationType'] ?? 'HOURS', ['HOURS', 'DAYS'])
                                ? $apiData['data']['features']['DurationType']
                                : 'HOURS',
                            'difficulty' => in_array($apiData['data']['features']['Difficulty'] ?? 'EASY', ['EASY', 'MEDIUM', 'HARD'])
                                ? $apiData['data']['features']['Difficulty']
                                : 'EASY',
                            'pickup_service' => (string) ($item->pickup_service ?? $apiData['data']['features']['Pickup Service'] ?? 'NO'),
                            'private_tour' => (string) ($item->private_tour ?? $apiData['data']['features']['Private Tour'] ?? 'NO'),
                            'published' => (bool) ($apiData['data']['published'] ?? false),
                            'time_zone' => $item->time_zone ?? $apiData['data']['time_zone'] ?? null,
                            'slug' => $slug,
                            'reviewRating' => $item->reviewRating ?? $apiData['data']['reviewRating'] ?? null,
                            'activityType' => in_array($apiData['data']['activityType'] ?? 'ACTIVITY', ['TOUR', 'ACTIVITY'])
                                ? $apiData['data']['activityType']
                                : 'ACTIVITY',
                            'bookingType' => in_array($apiData['data']['bookingType'] ?? 'SHARED', ['PRIVATE', 'SHARED'])
                                ? $apiData['data']['bookingType']
                                : 'SHARED',
                            'cutoffType' => in_array($apiData['data']['cutoffType'] ?? 'FIXED', ['FIXED', 'RELATIVE'])
                                ? $apiData['data']['cutoffType']
                                : 'FIXED',
                            'cutoffReferenceHour' => $apiData['data']['cutoffReferenceHour'] ?? null,
                            'cutoffReferenceMinute' => $apiData['data']['cutoffReferenceMinute'] ?? null,
                            'capacityType' => in_array($apiData['data']['capacityType'] ?? 'FIXED', ['FIXED', 'FLEXIBLE'])
                                ? $apiData['data']['capacityType']
                                : 'FIXED',
                            'meetingType' => in_array($apiData['data']['meetingType'] ?? 'POINT', ['POINT', 'LOCATION'])
                                ? $apiData['data']['meetingType']
                                : 'POINT',
                            'passCapacity' => $apiData['data']['passCapacity'] ?? null,
                            'passesAvailable' => $apiData['data']['passesAvailable'] ?? null,
                            'allowCustomizedBookings' => (bool) ($apiData['data']['allowCustomizedBookings'] ?? false),
                            'passportRequired' => (bool) ($apiData['data']['passportRequired'] ?? false),
                            'excluded' => $apiData['data']['excluded'] ?? null,
                            'included' => $apiData['data']['included'] ?? null,
                            'know_before_you_go' => $apiData['data']['know_before_you_go'] ?? null,
                            'activityCategories' => $apiData['data']['activityCategories'] ?? [],
                            'activityAttributes' => $apiData['data']['activityAttributes'] ?? [],
                            'highlights' => $apiData['data']['highlights'] ?? [],
                            'inclusions' => $apiData['data']['inclusions'] ?? [],
                            'exclusions' => $apiData['data']['exclusions'] ?? [],
                            'itinerary' => $apiData['data']['itinerary'] ?? [],
                            'status' => 'ACTIVE',
                        ];

                        $productNew = Product::create($productData);

                        // Location import
                        if (
                            isset($apiData['data']['location']) &&
                            !empty($apiData['data']['location']['city'])
                        ) {

                            Location::create([
                                'product_id'   => $productNew->id,
                                'city'         => $apiData['data']['location']['city'],
                                'countryCode'  => $apiData['data']['location']['countryCode'] ?? null,
                                'country'      => $apiData['data']['location']['country'] ?? null,
                                'coordinates'  => $apiData['data']['location']['coordinates'] ?? null,
                            ]);
                        }


                        // Cancellation policies
                        if (isset($apiData['data']['cancellation_policy'])) {
                            $cancelPolicyData = [
                                'product_id' => $productNew->id,
                                'policy' => $apiData['data']['cancellation_policy']['policy'] ?? null,
                                'tax' => $apiData['data']['cancellation_policy']['tax'] ?? null,
                                'policyType' => $apiData['data']['cancellation_policy']['policyType'] ?? null,
                            ];

                            $cancelPolicy = CancellationPolicy::create($cancelPolicyData);

                            // Cancellation policy details
                            if (
                                isset($apiData['data']['cancellation_policy']['details']) &&
                                is_array($apiData['data']['cancellation_policy']['details'])
                            ) {
                                foreach ($apiData['data']['cancellation_policy']['details'] as $detail) {
                                    $cancelPolicyDetailsData = [
                                        'cancellation_policy_id' => $cancelPolicy->id,
                                        'cutoffHours' => $detail['cutoffHours'] ?? null,
                                        'charge' => $detail['charge'] ?? null,
                                        'chargeType' => $detail['chargeType'] ?? null,
                                        'percentage' => $detail['percentage'] ?? null,
                                    ];
                                    CancellationPolicyDetail::create($cancelPolicyDetailsData);
                                }
                            }
                        }

                        // Images import
                        if (
                            isset($apiData['data']['media']['photos']) &&
                            is_array($apiData['data']['media']['photos'])
                        ) {
                            foreach ($apiData['data']['media']['photos'] as $photo) {
                                $imagesData = [
                                    'product_id' => $productNew->id,
                                    'original' => $photo['original'] ?? null,
                                    'large' => $photo['large'] ?? null,
                                    'preview' => $photo['preview'] ?? null,
                                ];
                                Image::create($imagesData);
                            }
                        }

                        // Video import
                        if (
                            isset($apiData['data']['media']['videos']) &&
                            is_array($apiData['data']['media']['videos'])
                        ) {
                            foreach ($apiData['data']['media']['videos'] as $video) {
                                $videoData = [
                                    'product_id' => $productNew->id,
                                    'sourceUrl' => $video['sourceUrl'] ?? null,
                                    'thumbnailUrl' => $video['thumbnailUrl'] ?? null,
                                    'previewUrl' => $video['previewUrl'] ?? null,
                                    'html' => $video['html'] ?? null,
                                    'providerName' => $video['providerName'] ?? null,
                                ];
                                Video::create($videoData);
                            }
                        }

                        // Keywords import
                        if (isset($apiData['data']['keywords']) && is_array($apiData['data']['keywords'])) {
                            foreach ($apiData['data']['keywords'] as $keywordName) {
                                $keywordName = trim($keywordName);

                                // Skip empty or invalid keywords
                                if ($keywordName === '') {
                                    continue;
                                }

                                // Remove unwanted characters, allow only letters, numbers, and spaces
                                $keywordName = preg_replace('/[^A-Za-z0-9 ]/', '', $keywordName);

                                // Skip if nothing remains after cleaning
                                if ($keywordName === '') {
                                    continue;
                                }

                                // Normalize capitalization
                                $keywordName = ucfirst(strtolower($keywordName));

                                // Insert if not exists
                                Keyword::firstOrCreate(['name' => $keywordName]);
                            }
                        }



                        // // Price import
                        // if (
                        //     isset($apiData['data']['priceList']) &&
                        //     is_array($apiData['data']['priceList']) &&
                        //     isset($apiData['data']['priceList']['pricesByDateRange'])
                        // ) {
                        //     $priceList = $apiData['data']['priceList'];

                        //     foreach ($priceList['pricesByDateRange'] as $dateRange) {
                        //         // Skip if rates are missing
                        //         if (!isset($dateRange['rates']) || !is_array($dateRange['rates']) || empty($dateRange['rates'])) {
                        //             continue;
                        //         }

                        //         $lowestAmount = null;

                        //         foreach ($dateRange['rates'] as $rate) {
                        //             if (!isset($rate['passengers']) || !is_array($rate['passengers'])) {
                        //                 continue;
                        //             }

                        //             foreach ($rate['passengers'] as $passenger) {
                        //                 $amount = isset($passenger['price']['amount']) ? floatval($passenger['price']['amount']) : null;
                        //                 if ($amount !== null && ($lowestAmount === null || $amount < $lowestAmount)) {
                        //                     $lowestAmount = $amount;
                        //                 }
                        //             }
                        //         }

                        //         // Skip if no valid price found
                        //         if ($lowestAmount === null) {
                        //             $lowestAmount = 0;
                        //         }

                        //         Price::create([
                        //             'product_id'       => $productNew->id,
                        //             'isPriceConverted' => $priceList['isPriceConverted'] ?? false,
                        //             'defaultCurrency'  => $priceList['defaultCurrency'] ?? 'USD',
                        //             'from'             => $dateRange['from'] ?? null,
                        //             'to'               => $dateRange['to'] ?? null,
                        //             'rates'            => $dateRange['rates'] ?? [],
                        //             'amount'           => $lowestAmount,
                        //         ]);
                        //     }
                        // }

                        // Price import
                        if (
                            isset($apiData['data']['priceList']) &&
                            is_array($apiData['data']['priceList']) &&
                            isset($apiData['data']['priceList']['pricesByDateRange'])
                        ) {
                            $priceList = $apiData['data']['priceList'];

                            foreach ($priceList['pricesByDateRange'] as $dateRange) {
                                // Skip if rates are missing
                                if (!isset($dateRange['rates']) || !is_array($dateRange['rates']) || empty($dateRange['rates'])) {
                                    continue;
                                }

                                $lowestAmount = null;

                                foreach ($dateRange['rates'] as $rate) {
                                    if (!isset($rate['passengers']) || !is_array($rate['passengers'])) {
                                        continue;
                                    }

                                    foreach ($rate['passengers'] as $passenger) {
                                        $amount = $passenger['price']['amount'] ?? null;

                                        // Only consider amounts greater than 0
                                        if ($amount !== null && $amount > 0 && ($lowestAmount === null || $amount < $lowestAmount)) {
                                            $lowestAmount = floatval($amount);
                                        }
                                    }
                                }

                                // Only create record if a valid lowestAmount above 0 exists
                                if ($lowestAmount !== null) {
                                    Price::create([
                                        'product_id'       => $productNew->id,
                                        'isPriceConverted' => $priceList['isPriceConverted'] ?? false,
                                        'defaultCurrency'  => $priceList['defaultCurrency'] ?? 'USD',
                                        'from'             => $dateRange['from'] ?? null,
                                        'to'               => $dateRange['to'] ?? null,
                                        'rates'            => $dateRange['rates'] ?? [],
                                        'amount'           => $lowestAmount,
                                    ]);
                                }
                            }
                        }




                        // Delete from temp table
                        $item->delete();
                        $importedCount++;
                    } catch (\Exception $e) {
                        Log::error("Failed to import product {$item->product_api_id}: " . $e->getMessage());
                        $errors[] = "Failed to import product {$item->product_api_id}: " . $e->getMessage();
                    }
                }

                DB::commit();

                $message = "{$importedCount} product(s) imported successfully.";
                if ($skippedCount > 0) {
                    $message .= " {$skippedCount} product(s) skipped (already exist).";
                }
                if (!empty($errors)) {
                    $message .= " Some errors occurred during import.";
                }

                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'imported' => $importedCount,
                    'skipped' => $skippedCount,
                    'errors' => $errors
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Bulk import error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to import products. Please try again.'
            ], 500);
        }
    }

    public function bulkDelete(Request $request)
    {
        try {
            $request->validate([
                'ids' => 'required|array|min:1',
                'ids.*' => 'required|string',
            ]);

            $deletedCount = TempProduct::whereIn('product_api_id', $request->ids)->delete();

            return response()->json([
                'success' => true,
                'message' => "{$deletedCount} temporary product(s) deleted successfully.",
                'deleted' => $deletedCount
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Bulk delete error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete products. Please try again.'
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $product = TempProduct::findOrFail($id);
            $product->delete();

            return response()->json([
                'success' => true,
                't-success' => true,
                'message' => 'Product deleted successfully!'
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found.'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Delete error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete product. Please try again.'
            ], 500);
        }
    }
}
