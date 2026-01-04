<?php

namespace App\Http\Controllers\Web\Backend\Product;

use App\Http\Controllers\Controller;
use App\Models\BarcodeType;
use App\Models\BookingQuestion;
use App\Models\CancellationPolicy;
use App\Models\CancellationPolicyDetail;
use App\Models\Categories;
use App\Models\HotelContactField;
use App\Models\HotelKeyword;
use App\Models\Image;
use App\Models\Keyword;
use App\Models\Location;
use App\Models\PassengerField;
use App\Models\price;
use App\Models\Product;
use App\Models\Vendor;
use App\Models\Video;
use App\Traits\ChunkFileUpload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class ProductController extends Controller
{
    use ChunkFileUpload;

    /**
     * Display a listing of the resource.
     */

    public function index(Request $request)
    {
        if ($request->ajax()) {
            // Eager load relationships to avoid N+1 queries
            $products = Product::with(['location', 'vendor', 'category'])->get();

            return DataTables::of($products)
                ->addIndexColumn()

                // City column
                ->addColumn('city', function ($row) {
                    if (!$row->location) {
                        return '<span class="text-muted">N/A</span>';
                    }
                    return e($row->location->city);
                })

                // Thumbnail column
                ->addColumn('thumbnail', function ($row) {
                    // Use accessor if available, else fallback logic
                    $url = $row->thumbnail && Storage::disk('public')->exists($row->thumbnail)
                        ? asset('storage/' . $row->thumbnail)
                        : (filter_var($row->thumbnail, FILTER_VALIDATE_URL)
                            ? $row->thumbnail
                            : asset('frontend/default-avatar-profile.jpg'));

                    return '<img src="' . $url . '" width="50" height="50" style="object-fit:cover;border-radius:6px;">';
                })

                // Action buttons
                ->addColumn('action', function ($row) {
                    return '
                    <div class="btn-group btn-group-sm" role="group" aria-label="Actions">
                        <a href="' . route('product.edit', $row) . '" class="btn btn-primary fs-14 text-white" title="Edit">
                            <i class="fe fe-edit"></i>
                        </a>
                        <button type="button" onclick="showDeleteConfirm(' . $row->id . ')" class="btn btn-danger fs-14 text-white" title="Delete">
                            <i class="fe fe-trash"></i>
                        </button>
                    </div>
                ';
                })

                ->rawColumns(['city', 'thumbnail', 'action'])
                ->make(true);
        }

        return view('backend.layouts.product.index');
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $vendors = Vendor::orderBy('name')->pluck('name', 'id');
        $categories = Categories::orderBy('name')->pluck('name', 'id');
        $barcodeTypes = BarcodeType::orderBy('name')->pluck('name', 'id');
        $allKeywords = Keyword::all();

        return view('backend.layouts.product.create', compact('vendors', 'categories', 'barcodeTypes', 'allKeywords'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            // Category
            'use_existing_category' => 'required|boolean',
            'category_id' => 'required_if:use_existing_category,1|nullable|exists:categories,id',
            'category.name' => 'required_if:use_existing_category,0|nullable|string|max:255',
            'category.slug' => 'required_if:use_existing_category,0|nullable|string|unique:categories,slug',
            'category.type' => 'required_if:use_existing_category,0|nullable|string|max:255',

            // Barcode
            'use_existing_barcode' => 'required|boolean',
            'barcode_type_id' => 'required_if:use_existing_barcode,1|nullable|exists:barcode_types,id',
            'barcode_type.name' => 'required_if:use_existing_barcode,0|nullable|string|max:255',

            // Vendor
            'use_existing_vendor' => 'required|boolean',
            'vendor_id' => 'required_if:use_existing_vendor,1|nullable|exists:vendors,id',
            'vendor.name' => 'required_if:use_existing_vendor,0|nullable|string|max:255',
            'vendor.currency' => 'nullable|string',
            'vendor.rating' => 'nullable|integer|min:0|max:5',
            'vendor.reviews' => 'nullable|integer|min:0',
            'vendor.link' => 'nullable|url',

            // Product
            'title' => 'required|string|max:1000',
            'description' => 'nullable|string',
            'thumbnail' => 'nullable|image|max:2048',
            'duration' => 'nullable|string|max:255',
            'difficulty' => 'nullable|in:EASY,MEDIUM,HARD',
            'pickup_service' => 'nullable|string|max:255',
            'private_tour' => 'nullable|string|max:255',
            'published' => 'required|boolean',
            'slug' => 'nullable|string|max:255|unique:products,slug',
            'reviewRating' => 'nullable|integer|min:0|max:5',
            'activityType' => 'nullable|in:TOUR,ACTIVITY',
            'bookingType' => 'nullable|in:PRIVATE,SHARED',
            'cutoffType' => 'nullable|in:FIXED,RELATIVE',
            'cutoffReferenceHour' => 'nullable|integer|min:0',
            'cutoffReferenceMinute' => 'nullable|integer|min:0',
            'capacityType' => 'nullable|in:FIXED,FLEXIBLE',
            'passCapacity' => 'nullable|integer|min:0',
            'passesAvailable' => 'nullable|integer|min:0',
            'allowCustomizedBookings' => 'required|boolean',
            'passportRequired' => 'required|boolean',
            'status' => 'nullable|in:ACTIVE,INACTIVE',

            // JSON
            'activityAttributes' => 'nullable|json',
            'highlights' => 'nullable|json',
            'inclusions' => 'nullable|json',
            'exclusions' => 'nullable|json',
            'itinerary' => 'nullable|json',

            // Location
            'location.city' => 'required|string',
            'location.countryCode' => 'required|string',
            'location.country' => 'required|string',
            'location.coordinates' => 'nullable|json',

            // Cancellation
            'cancellation_policies' => 'nullable|array',
            'cancellation_policies.*.policy' => 'required|string',
            'cancellation_policies.*.policyType' => 'nullable|string',
            'cancellation_policies.*.tax' => 'nullable|string',
            'cancellation_policies.*.details' => 'nullable|array',
            'cancellation_policies.*.details.*.cutoffHours' => 'nullable|integer|min:0',
            'cancellation_policies.*.details.*.charge' => 'nullable|integer|min:0',
            'cancellation_policies.*.details.*.chargeType' => 'nullable|in:percentage,fixed',
            'cancellation_policies.*.details.*.percentage' => 'nullable|string',

            // Pricing
            'price.defaultCurrency' => 'required|string',
            'price.isPriceConverted' => 'nullable|boolean',
            'price.from' => 'nullable|date',
            'price.to' => 'nullable|date|after_or_equal:price.from',
            'price.amount' => 'required|numeric|min:0',
            'price.rates' => 'nullable|json',

            //booking questions
            'booking_question.personalData' => 'nullable|boolean',
            'booking_question.required' => 'nullable|boolean',
            'booking_question.selectFromOptions' => 'nullable|boolean',
            'booking_question.selectMultiple' => 'nullable|boolean',
            'booking_question.requiredBeforeDeparture' => 'nullable|boolean',

            'booking_question.questionCode' => 'nullable|string|max:255',
            'booking_question.label' => 'nullable|string',
            'booking_question.help' => 'nullable|string',
            'booking_question.placeholder' => 'nullable|string|max:255',
            'booking_question.dataType' => 'nullable|in:string,number,date,email,phone,boolean',

            'booking_question.context' => 'nullable|string|max:255',
            'booking_question.pricingCategoryTriggerSelection' => 'nullable|string|max:255',
            'booking_question.rateTriggerSelection' => 'nullable|string|max:255',
            'booking_question.extraTriggerSelection' => 'nullable|string|max:255',

            'booking_question.options' => 'nullable|json',
            'booking_question.flags' => 'nullable|json',
            // -------------------
            // Passenger & Hotel Fields
            // -------------------
            'passenger_fields' => 'nullable|string',
            'hotel_contact_fields' => 'nullable|string',

            // -------------------
            // Keywords
            // -------------------
            'keywords' => 'nullable|string',
            'hotel_keywords' => 'nullable|string',

            // -------------------
            // Media
            // -------------------
            // Image validation
            // 'images' => 'required|array',
            // 'images.*.original' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
            // 'images.*.large'    => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
            // 'images.*.preview'  => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:10240',
        ]);




        DB::beginTransaction();

        try {
            // -------------------
            // Vendor, Barcode, Category
            // -------------------
            $vendorId = $validated['use_existing_vendor'] ? $validated['vendor_id'] : Vendor::create($validated['vendor'])->id;
            $barcodeTypeId = $validated['use_existing_barcode'] ? $validated['barcode_type_id'] : BarcodeType::create($validated['barcode_type'])->id;
            $categoryId = $validated['use_existing_category'] ? $validated['category_id'] : Categories::create($validated['category'])->id;

            // -------------------
            // Product
            // -------------------
            $product = Product::create([
                'vendor_id' => $vendorId,
                'barcode_type_id' => $barcodeTypeId,
                'category_id' => $categoryId,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'duration' => $validated['duration'] ?? null,
                'difficulty' => $validated['difficulty'],
                'pickup_service' => $validated['pickup_service'] ?? null,
                'private_tour' => $validated['private_tour'] ?? null,
                'published' => $validated['published'],
                'slug' => $validated['slug'] ?? Str::slug($validated['title']),
                'reviewRating' => $validated['reviewRating'] ?? null,
                'activityType' => $validated['activityType'] ?? 'ACTIVITY',
                'bookingType' => $validated['bookingType'] ?? 'SHARED',
                'cutoffType' => $validated['cutoffType'] ?? 'FIXED',
                'cutoffReferenceHour' => $validated['cutoffReferenceHour'] ?? null,
                'cutoffReferenceMinute' => $validated['cutoffReferenceMinute'] ?? null,
                'capacityType' => $validated['capacityType'] ?? 'FIXED',
                'passCapacity' => $validated['passCapacity'] ?? null,
                'passesAvailable' => $validated['passesAvailable'] ?? null,
                'allowCustomizedBookings' => $request->boolean('allowCustomizedBookings'),
                'passportRequired' => $request->boolean('passportRequired'),
                'status' => $validated['status'],
                'activityAttributes' => isset($validated['activityAttributes']) ? json_decode($validated['activityAttributes'], true) : null,
                'highlights' => isset($validated['highlights']) ? json_decode($validated['highlights'], true) : null,
                'inclusions' => isset($validated['inclusions']) ? json_decode($validated['inclusions'], true) : null,
                'exclusions' => isset($validated['exclusions']) ? json_decode($validated['exclusions'], true) : null,
                'itinerary' => isset($validated['itinerary']) ? json_decode($validated['itinerary'], true) : null,
            ]);

            // -------------------
            // Thumbnail
            // -------------------

            if ($request->hasFile('thumbnail')) {
                $thumbnailFile = $request->file('thumbnail');

                // Store in public/products folder with unique name
                $path = $thumbnailFile->store('uploads/thumbnail', 'public');

                // Update product record
                $product->update([
                    'thumbnail' => $path
                ]);
            }

            // -------------------
            // Location
            // -------------------
            Location::create([
                'product_id' => $product->id,
                'city' => $validated['location']['city'],
                'countryCode' => strtoupper($validated['location']['countryCode']),
                'country' => $validated['location']['country'],
                'coordinates' => isset($validated['location']['coordinates']) ? json_decode($validated['location']['coordinates'], true) : null,
            ]);

            // -------------------
            // Price
            // -------------------
            Price::create([
                'product_id' => $product->id,
                'defaultCurrency' => $validated['price']['defaultCurrency'],
                'isPriceConverted' => $request->boolean('price.isPriceConverted'),
                'from' => $validated['price']['from'] ?? null,
                'to' => $validated['price']['to'] ?? null,
                'rates' => isset($validated['price']['rates']) ? json_decode($validated['price']['rates'], true) : [],
                'amount' => $validated['price']['amount'],
            ]);

            // -------------------
            // Cancellation Policies
            // -------------------
            foreach ($validated['cancellation_policies'] ?? [] as $policyData) {
                $policy = CancellationPolicy::create([
                    'product_id' => $product->id,
                    'policy' => $policyData['policy'],
                    'policyType' => $policyData['policyType'] ?? null,
                    'tax' => $policyData['tax'] ?? null,
                ]);

                foreach ($policyData['details'] ?? [] as $detail) {
                    CancellationPolicyDetail::create([
                        'cancellation_policy_id' => $policy->id,
                        'cutoffHours' => $detail['cutoffHours'] ?? null,
                        'charge' => $detail['charge'] ?? null,
                        'chargeType' => $detail['chargeType'] ?? null,
                        'percentage' => $detail['percentage'] ?? null,
                    ]);
                }
            }

            // -------------------
            // Booking Question
            // -------------------
            if (!empty($validated['booking_question'])) {
                $bq = $validated['booking_question'];
                BookingQuestion::create([
                    'product_id' => $product->id,
                    'personalData' => $bq['personalData'] ?? false,
                    'required' => $bq['required'] ?? false,
                    'selectFromOptions' => $bq['selectFromOptions'] ?? false,
                    'selectMultiple' => $bq['selectMultiple'] ?? false,
                    'requiredBeforeDeparture' => $bq['requiredBeforeDeparture'] ?? false,
                    'questionCode' => $bq['questionCode'] ?? null,
                    'label' => $bq['label'] ?? null,
                    'help' => $bq['help'] ?? null,
                    'placeholder' => $bq['placeholder'] ?? null,
                    'dataType' => $bq['dataType'] ?? null,
                    'context' => $bq['context'] ?? null,
                    'pricingCategoryTriggerSelection' => $bq['pricingCategoryTriggerSelection'] ?? null,
                    'rateTriggerSelection' => $bq['rateTriggerSelection'] ?? null,
                    'extraTriggerSelection' => $bq['extraTriggerSelection'] ?? null,
                    'options' => isset($bq['options']) ? json_decode($bq['options'], true) : null,
                    'flags' => isset($bq['flags']) ? json_decode($bq['flags'], true) : null,
                ]);
            }

            // -------------------
            // Passenger & Hotel Fields
            // -------------------
            foreach (json_decode($validated['passenger_fields'] ?? '[]', true) as $pf) {
                PassengerField::create([
                    'product_id' => $product->id,
                    'field' => $pf['field'],
                    'required' => $pf['required'] ?? false,
                    'requiredBeforeDeparture' => $pf['requiredBeforeDeparture'] ?? false,
                ]);
            }
            foreach (json_decode($validated['hotel_contact_fields'] ?? '[]', true) as $hf) {
                HotelContactField::create([
                    'product_id' => $product->id,
                    'field' => $hf['field'],
                    'required' => $hf['required'] ?? false,
                    'requiredBeforeDeparture' => $hf['requiredBeforeDeparture'] ?? false,
                ]);
            }

            // -------------------
            // Keywords
            // -------------------
            foreach (json_decode($validated['keywords'] ?? '[]', true) as $kw) {
                Keyword::firstOrCreate(['name' => $kw]);
            }
            foreach (json_decode($validated['hotel_keywords'] ?? '[]', true) as $kw) {
                $keywordId = $kw['keyword_id'] ?? Keyword::firstOrCreate(['name' => $kw['name']])->id;
                HotelKeyword::firstOrCreate(['product_id' => $product->id, 'keyword_id' => $keywordId]);
            }







            DB::commit();
            return redirect()->route('product.index')->with('success', 'Product created successfully!');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Product store failed: ' . $e->getMessage());
            abort(500, 'Upload failed. Please try again.');
        }
    }




    public function edit($id)
    {
        $product = Product::findOrFail($id);
        $vendors = Vendor::orderBy('name')->pluck('name', 'id');
        $categories = Categories::orderBy('name')->pluck('name', 'id');
        $barcodeTypes = BarcodeType::orderBy('name')->pluck('name', 'id');
        $allKeywords = Keyword::get();



        return view('backend.layouts.product.edit', compact('product', 'vendors', 'categories', 'barcodeTypes', 'allKeywords'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            // ------------------- CATEGORY -------------------
            'use_existing_category' => 'required|boolean',
            'category_id' => 'required_if:use_existing_category,1|nullable|exists:categories,id',
            'category.name' => 'required_if:use_existing_category,0|nullable|string|max:255',
            'category.slug' => 'required_if:use_existing_category,0|nullable|string|unique:categories,slug,' . ($product->category_id ?? 'NULL'),
            'category.type' => 'required_if:use_existing_category,0|nullable|string|max:255',

            // ------------------- BARCODE -------------------
            'use_existing_barcode' => 'required|boolean',
            'barcode_type_id' => 'required_if:use_existing_barcode,1|nullable|exists:barcode_types,id',
            'barcode_type.name' => 'required_if:use_existing_barcode,0|nullable|string|max:255',

            // ------------------- VENDOR -------------------
            'use_existing_vendor' => 'required|boolean',
            'vendor_id' => 'required_if:use_existing_vendor,1|nullable|exists:vendors,id',
            'vendor.name' => 'required_if:use_existing_vendor,0|nullable|string|max:255',
            'vendor.currency' => 'nullable|string',
            'vendor.rating' => 'nullable|integer|min:0|max:5',
            'vendor.reviews' => 'nullable|integer|min:0',
            'vendor.link' => 'nullable|url',

            // ------------------- PRODUCT -------------------
            'title' => 'required|string|max:1000',
            'description' => 'nullable|string',
            'thumbnail' => 'nullable|image|max:2048',
            'duration' => 'nullable|string|max:255',
            'difficulty' => 'nullable|in:EASY,MEDIUM,HARD',
            'pickup_service' => 'nullable|string|max:255',
            'private_tour' => 'nullable|string|max:255',
            'published' => 'required|boolean',
            'slug' => 'nullable|string|max:255|unique:products,slug,' . $product->id,
            'reviewRating' => 'nullable|integer|min:0|max:5',
            'activityType' => 'nullable|in:TOUR,ACTIVITY',
            'bookingType' => 'nullable|in:PRIVATE,SHARED',
            'cutoffType' => 'nullable|in:FIXED,RELATIVE',
            'cutoffReferenceHour' => 'nullable|integer|min:0',
            'cutoffReferenceMinute' => 'nullable|integer|min:0',
            'capacityType' => 'nullable|in:FIXED,FLEXIBLE',
            'passCapacity' => 'nullable|integer|min:0',
            'passesAvailable' => 'nullable|integer|min:0',
            'allowCustomizedBookings' => 'required|boolean',
            'passportRequired' => 'required|boolean',
            'status' => 'nullable|in:ACTIVE,INACTIVE',

            // ------------------- JSON -------------------
            'activityAttributes' => 'nullable|json',
            'highlights' => 'nullable|json',
            'inclusions' => 'nullable|json',
            'exclusions' => 'nullable|json',
            'itinerary' => 'nullable|json',

            // ------------------- LOCATION -------------------
            'location.city' => 'required|string',
            'location.countryCode' => 'required|string',
            'location.country' => 'required|string',
            'location.coordinates' => 'nullable|json',

            // ------------------- CANCELLATION -------------------
            'cancellation_policies' => 'nullable|array',
            'cancellation_policies.*.policy' => 'required|string',
            'cancellation_policies.*.policyType' => 'nullable|string',
            'cancellation_policies.*.tax' => 'nullable|string',
            'cancellation_policies.*.details' => 'nullable|array',
            'cancellation_policies.*.details.*.cutoffHours' => 'nullable|integer|min:0',
            'cancellation_policies.*.details.*.charge' => 'nullable|integer|min:0',
            'cancellation_policies.*.details.*.chargeType' => 'nullable|in:percentage,fixed',
            'cancellation_policies.*.details.*.percentage' => 'nullable|string',

            // ------------------- PRICING -------------------
            'price.defaultCurrency' => 'required|string',
            'price.isPriceConverted' => 'nullable|boolean',
            'price.from' => 'nullable|date',
            'price.to' => 'nullable|date|after_or_equal:price.from',
            'price.amount' => 'required|numeric|min:0',
            'price.rates' => 'nullable|json',

            // ------------------- BOOKING QUESTIONS -------------------
            'booking_question' => 'nullable|array',

            // ------------------- PASSENGER & HOTEL -------------------
            'passenger_fields' => 'nullable|string',
            'hotel_contact_fields' => 'nullable|string',

            // ------------------- KEYWORDS -------------------
            'keywords' => 'nullable|string',
            'hotel_keywords' => 'nullable|string',

            // // ------------------- MEDIA -------------------
            // 'images_data' => 'nullable|string',
            // 'images.*' => 'nullable|file|mimes:jpeg,jpg,png,gif,webp|max:5120',
            // 'videos_data' => 'nullable|string',
            // 'videos.*' => 'nullable|file|mimes:mp4,mov,avi,mkv',
        ]);

        DB::beginTransaction();
        try {
            // ------------------- VENDOR / CATEGORY / BARCODE -------------------
            $vendorId = $validated['use_existing_vendor']
                ? $validated['vendor_id']
                : Vendor::updateOrCreate(['name' => $validated['vendor']['name']], $validated['vendor'])->id;

            $categoryId = $validated['use_existing_category']
                ? $validated['category_id']
                : Categories::updateOrCreate(['name' => $validated['category']['name']], $validated['category'])->id;

            $barcodeTypeId = $validated['use_existing_barcode']
                ? $validated['barcode_type_id']
                : BarcodeType::updateOrCreate(['name' => $validated['barcode_type']['name']], $validated['barcode_type'])->id;

            // ------------------- PRODUCT -------------------
            $product->update([
                'vendor_id' => $vendorId,
                'category_id' => $categoryId,
                'barcode_type_id' => $barcodeTypeId,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'duration' => $validated['duration'] ?? null,
                'difficulty' => $validated['difficulty'] ?? null,
                'pickup_service' => $validated['pickup_service'] ?? null,
                'private_tour' => $validated['private_tour'] ?? null,
                'published' => $validated['published'],
                'slug' => $validated['slug'] ?? Str::slug($validated['title']),
                'reviewRating' => $validated['reviewRating'] ?? null,
                'activityType' => $validated['activityType'] ?? 'ACTIVITY',
                'bookingType' => $validated['bookingType'] ?? 'SHARED',
                'cutoffType' => $validated['cutoffType'] ?? 'FIXED',
                'cutoffReferenceHour' => $validated['cutoffReferenceHour'] ?? null,
                'cutoffReferenceMinute' => $validated['cutoffReferenceMinute'] ?? null,
                'capacityType' => $validated['capacityType'] ?? 'FIXED',
                'passCapacity' => $validated['passCapacity'] ?? null,
                'passesAvailable' => $validated['passesAvailable'] ?? null,
                'allowCustomizedBookings' => $request->boolean('allowCustomizedBookings'),
                'passportRequired' => $request->boolean('passportRequired'),
                'status' => $validated['status'] ?? null,
                'activityAttributes' => isset($validated['activityAttributes']) ? json_decode($validated['activityAttributes'], true) : null,
                'highlights' => isset($validated['highlights']) ? json_decode($validated['highlights'], true) : null,
                'inclusions' => isset($validated['inclusions']) ? json_decode($validated['inclusions'], true) : null,
                'exclusions' => isset($validated['exclusions']) ? json_decode($validated['exclusions'], true) : null,
                'itinerary' => isset($validated['itinerary']) ? json_decode($validated['itinerary'], true) : null,
            ]);

            // ------------------- THUMBNAIL -------------------
            if ($request->hasFile('thumbnail')) {
                $thumbnailFile = $request->file('thumbnail');

                // Store in public/products folder with unique name
                $path = $thumbnailFile->store('uploads/thumbnail', 'public');

                // Update product record
                $product->update([
                    'thumbnail' => $path
                ]);
            }

            // ------------------- LOCATION -------------------
            $product->locations()->updateOrCreate(
                [], // single location per product
                [
                    'city' => $validated['location']['city'],
                    'countryCode' => strtoupper($validated['location']['countryCode']),
                    'country' => $validated['location']['country'],
                    'coordinates' => isset($validated['location']['coordinates']) ? json_decode($validated['location']['coordinates'], true) : null,
                ]
            );

            // ------------------- PRICE -------------------
            $product->prices()->updateOrCreate([], [
                'defaultCurrency' => $validated['price']['defaultCurrency'],
                'amount' => $validated['price']['amount'],
                'isPriceConverted' => $request->boolean('price.isPriceConverted'),
                'from' => $validated['price']['from'] ?? null,
                'to' => $validated['price']['to'] ?? null,
                'rates' => isset($validated['price']['rates']) ? json_decode($validated['price']['rates'], true) : [],
            ]);

            // ------------------- CANCELLATION -------------------
            $product->cancellationPolicies()->delete();
            foreach ($validated['cancellation_policies'] ?? [] as $policyData) {
                $policy = CancellationPolicy::create([
                    'product_id' => $product->id,
                    'policy' => $policyData['policy'],
                    'policyType' => $policyData['policyType'] ?? null,
                    'tax' => $policyData['tax'] ?? null,
                ]);

                foreach ($policyData['details'] ?? [] as $detail) {
                    CancellationPolicyDetail::create([
                        'cancellation_policy_id' => $policy->id,
                        'cutoffHours' => $detail['cutoffHours'] ?? null,
                        'charge' => $detail['charge'] ?? null,
                        'chargeType' => $detail['chargeType'] ?? null,
                        'percentage' => $detail['percentage'] ?? null,
                    ]);
                }
            }

            // ------------------- BOOKING QUESTION -------------------
            $product->bookingQuestions()->delete();
            if (!empty($validated['booking_question'])) {
                $bq = $validated['booking_question'];
                BookingQuestion::create([
                    'product_id' => $product->id,
                    'personalData' => $bq['personalData'] ?? false,
                    'required' => $bq['required'] ?? false,
                    'selectFromOptions' => $bq['selectFromOptions'] ?? false,
                    'selectMultiple' => $bq['selectMultiple'] ?? false,
                    'requiredBeforeDeparture' => $bq['requiredBeforeDeparture'] ?? false,
                    'questionCode' => $bq['questionCode'] ?? null,
                    'label' => $bq['label'] ?? null,
                    'help' => $bq['help'] ?? null,
                    'placeholder' => $bq['placeholder'] ?? null,
                    'dataType' => $bq['dataType'] ?? null,
                    'context' => $bq['context'] ?? null,
                    'pricingCategoryTriggerSelection' => $bq['pricingCategoryTriggerSelection'] ?? null,
                    'rateTriggerSelection' => $bq['rateTriggerSelection'] ?? null,
                    'extraTriggerSelection' => $bq['extraTriggerSelection'] ?? null,
                    'options' => isset($bq['options']) ? json_decode($bq['options'], true) : null,
                    'flags' => isset($bq['flags']) ? json_decode($bq['flags'], true) : null,
                ]);
            }

            // ------------------- PASSENGER & HOTEL -------------------
            $product->passengerFields()->delete();
            foreach (json_decode($validated['passenger_fields'] ?? '[]', true) as $pf) {
                $product->passengerFields()->create($pf);
            }

            $product->hotelContactFields()->delete();
            foreach (json_decode($validated['hotel_contact_fields'] ?? '[]', true) as $hf) {
                $product->hotelContactFields()->create($hf);
            }

            // ------------------- KEYWORDS -------------------
            $product->hotelKeywords()->delete();
            foreach (json_decode($validated['keywords'] ?? '[]', true) as $kw) {
                Keyword::firstOrCreate(['name' => $kw]);
            }
            foreach (json_decode($validated['hotel_keywords'] ?? '[]', true) as $kw) {
                $keywordId = $kw['keyword_id'] ?? Keyword::firstOrCreate(['name' => $kw['name']])->id;
                HotelKeyword::firstOrCreate(['product_id' => $product->id, 'keyword_id' => $keywordId]);
            }

            // // ------------------- IMAGES -------------------
            // $product->images()->delete();
            // if ($request->hasFile('images')) {
            //     foreach ($request->file('images') as $file) {
            //         $imagePath = $this->handleChunkedUploadPublic($file, ['chunk' => 0, 'index' => 1, 'total_chunks' => 1], 'products/images');
            //         Image::create([
            //             'product_id' => $product->id,
            //             'original' => $imagePath,
            //             'large' => $imagePath,
            //             'preview' => $imagePath,
            //         ]);
            //     }
            // }

            // // ------------------- VIDEOS -------------------
            // $product->videos()->delete();
            // if ($request->hasFile('videos')) {
            //     foreach ($request->file('videos') as $file) {
            //         $videoPath = $this->handleChunkedUploadPublic($file, ['chunk' => 0, 'index' => 1, 'total_chunks' => 1], 'products/videos');
            //         Video::create([
            //             'product_id' => $product->id,
            //             'source_url' => asset('storage/' . $videoPath),
            //             'file_name' => $file->getClientOriginalName(),
            //             'provider_name' => 'Local',
            //             'type' => 'file',
            //         ]);
            //     }
            // }

            DB::commit();

            return redirect()->route('product.index')->with('success', 'Product updated successfully!');
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Product update failed: ' . $e->getMessage());
            abort(500, 'Update failed. Please try again.');
        }
    }




    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $product = Product::findOrFail($id);

            // Delete the thumbnail if it exists
            if ($product->thumbnail && Storage::disk('public')->exists($product->thumbnail)) {
                Storage::disk('public')->delete($product->thumbnail);
            }

            $product->delete();

            return response()->json([
                'success' => true,
                'message' => 'Product deleted successfully.',
            ]);
        } catch (\Exception $e) {
            Log::error('Product delete failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Delete failed. Please try again.',
            ], 500);
        }
    }
}
