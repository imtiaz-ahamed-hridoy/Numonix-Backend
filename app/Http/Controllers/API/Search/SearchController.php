<?php

namespace App\Http\Controllers\API\Search;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function search(Request $request)
    {
        $query = Product::query()->with([
            'vendor',
            'category',
            'keywords',
            'location',
            'availabilities',
        ]);

        // Global search
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('title', 'LIKE', "%{$search}%")
                    ->orWhere('description', 'LIKE', "%{$search}%")
                    ->orWhere('slug', 'LIKE', "%{$search}%")
                    ->orWhereHas('vendor', fn($q2) => $q2->where('name', 'LIKE', "%{$search}%"))
                    ->orWhereHas('category', fn($q3) => $q3->where('name', 'LIKE', "%{$search}%"))
                    ->orWhereHas('keywords', fn($q4) => $q4->where('name', 'LIKE', "%{$search}%"))
                    ->orWhereHas('location', fn($q5) => $q5->where('address', 'LIKE', "%{$search}%"))
                    ->orWhereHas(
                        'availabilities',
                        fn($q6) =>
                        $q6->where('start_date', 'LIKE', "%{$search}%")
                            ->orWhere('end_date', 'LIKE', "%{$search}%")
                    );
            });
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Get all products
        $products = $query->get();
        $location = $query->with('location')->get();

        // API response
        return response()->json([
            'success' => true,
            'message' => 'Products retrieved successfully',
            'data' => [$products, $location],

        ]);
    }





    /**
     * Show the form for creating a new resource.
     */
    public function searchByExperience()
    {
        $products = Product::query()
            ->select('id', 'title', 'reviewRating', 'thumbnail', 'duration', 'published')
            ->where('status', 'ACTIVE') // only active products
            ->orderBy('reviewRating', 'desc') // highest rated first
            ->get();

        // Map to minimal structure for the UI
        $data = $products->map(function ($product) {
            return [
                'id' => $product->id,
                'title' => $product->title,
                'reviewRating' => $product->reviewRating,
                'thumbnail' => $product->thumbnail,
                'duration' => $product->duration ?? 'Duration available',
                'confirmation' => $product->published ? 'Instant Confirmation' : 'Pending',
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Products retrieved successfully',
            'data' => $data
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function searchByActivity()
    {
        $products = Product::query()
            ->select('id', 'title', 'reviewRating', 'thumbnail', 'duration', 'published')
            ->where('status', 'ACTIVE') // only active products
            ->orderBy('reviewRating', 'desc') // highest rated first
            ->get();

        // Map to minimal structure for the UI
        $data = $products->map(function ($product) {
            return [
                'id' => $product->id,
                'title' => $product->title,
                'reviewRating' => $product->reviewRating,
                'thumbnail' => $product->thumbnail,
                'duration' => $product->duration ?? 'Duration available',
                'confirmation' => $product->published ? 'Instant Confirmation' : 'Pending',
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Products retrieved successfully',
            'data' => $data
        ]);
    }

    public function allActivitys(Request $request)
    {
        $query = Product::query()
            ->with(['price', 'location'])
            ->where('status', 'ACTIVE');

        // --------------------
        // PRICE FILTER
        // --------------------
        if ($request->filled('price')) {
            $query->whereHas('price', function ($q) use ($request) {
                $q->where('amount', '>=', (float)$request->price);
            });
        }

        // --------------------
        // DURATION FILTER
        // --------------------
        if ($request->filled('duration')) {
            $query->where('duration', (int)$request->duration);
        }

        // --------------------
        // HOURLY FILTER (durationType HOURS vs DAYS)
        // --------------------
        if ($request->filled('hourly')) {
            $isHourly = filter_var($request->hourly, FILTER_VALIDATE_BOOLEAN);
            $query->where('durationType', $isHourly ? 'HOURS' : 'DAYS');
        }

        // --------------------
        // PRIVATE TOUR FILTER
        // --------------------
        if ($request->filled('private_tour')) {
            $privateTour = filter_var($request->private_tour, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
            $query->where('private_tour', $privateTour);
        }

        // --------------------
        // LANGUAGE / CURRENCY FILTER VIA LOCATION
        // --------------------
        if ($request->filled('languages')) {
            $languages = array_filter(explode(',', $request->languages));
            if (!empty($languages)) {
                $query->whereHas('location', function ($q) use ($languages) {
                    $q->whereIn('currency', $languages);
                });
            }
        }

        // --------------------
        // SORTING
        // --------------------
        $sortBy = $request->get('sortBy', 'popular');
        match ($sortBy) {
            'popular' => $query->orderByDesc('reviewRating'),
            'latest'  => $query->orderByDesc('created_at'),
            default   => $query->orderByDesc('reviewRating'),
        };

        // --------------------
        // FETCH PRODUCTS
        // --------------------
        $products = $query->get();

        if ($products->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Products not available',
                'data'    => [],
                'meta'    => ['total' => 0],
            ]);
        }

        $products = $products->map(fn($product) => [
            'id'                => $product->id,
            'title'             => $product->title,
            'reviewRating'      => $product->reviewRating,
            'thumbnail'         => $product->thumbnail,
            'duration'          => $product->duration
                ? $product->duration . ' hours'
                : ($product->durationType === 'HOURS' ? 'Hourly available' : 'Full day available'),
            'price'             => $product->price?->amount ?? 0,
            'location_currency' => $product->location?->currency,
            'hourly'            => $product->durationType === 'HOURS' ? 'Yes' : 'No',
            'private_tour'      => $product->private_tour === '1' ? 'Yes' : 'No',
            'confirmation'      => $product->published ? 'Instant Confirmation' : 'Pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Products retrieved successfully',
            'data'    => $products,
            'meta'    => ['total' => $products->count()],
        ]);
    }
}
