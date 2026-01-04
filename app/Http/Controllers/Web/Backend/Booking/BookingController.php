<?php

namespace App\Http\Controllers\Web\Backend\Booking;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Controller;
use App\Models\{AvailabilityCheck, Booking, Product, ProductItems};
use App\Services\Provider\{BokunService, GlobaltixService, ProviderFactory};
use App\Traits\ApiResponse;

class BookingController extends Controller
{
    use ApiResponse;

    protected BokunService $bokun;
    protected GlobaltixService $globaltix;

    public function __construct(BokunService $bokun, GlobaltixService $globaltix)
    {
        $this->bokun = $bokun;
        $this->globaltix = $globaltix;
    }




    /**
     * GET /api/products/{id}
     * Show full details of an Activity/Product from Bokun and Globaltix
     */
    public function show(Request $request)
    {
        $productId = $request->get('product_id', '1');
        $language = $request->get('language', 'en');
        $currency = $request->get('currency', 'USD');
        $api_platform = $request->get('api_platform', 'bokun');

        $product = Product::find($productId);

        if (!$product) {
            return $this->error('product not found', 404);
        }

        $id = $product->product_api_id;

        if (!$id) {
            return $this->success('Data fetch successfully', $product, 200);
        }

        $data = [];

        // ✅ Get correct provider (Bokun, Globaltix, etc.)
        $providerService = ProviderFactory::make($api_platform);

        // ✅ Call provider API (now supports Bokun-style availability check)
        $data = $providerService->getFullProductData($id, $language, $currency);

        return $this->success('Data fetch successfully', $data, 200);
    }

    /**
     * GET /api/products/{id}
     * Show full details of an Activity/Product from Bokun and Globaltix
     */
    public function rawData(Request $request)
    {
        $id = $request->get('product_id', '1');
        $api_platform = $request->get('api_platform', '1');
        $language = $request->get('language', 'en');
        $currency = $request->get('currency', 'USD');

        //        $product = ProductItems::find($productId);
        //        if (!$product) {
        //            $this->error('product not found', 404);
        //        }

        //        $id = $product->product_api_id;

        //        if (!$id)
        //        {
        //            $this->success('Data fetch successfully', $product, 200);
        //        }

        $data = [];



        //  Get correct provider (Bokun, Globaltix, etc.)
        $providerService = ProviderFactory::make($api_platform);

        //  Call provider API (now supports Bokun-style availability check)
        $data = $providerService->getFullProductDataRaw($id, $language, $currency);

        return $this->success('Data fetch successfully', $data, 200);
    }

    /**
     * POST /api/check-availability
     * body: product_id, activity_api_id (optional if product has api_id), date, pax
     */


    /**
     * POST /api/book
     * body: product_id, activity_api_id (optional), date, pax, customer: {name,email,phone}
     */
    // public function book(Request $request)
    // {
    //     $data = $request->validate([
    //         'product_id' => 'required|integer|exists:product_items,id',
    //         'activity_api_id' => 'sometimes|string',
    //         'date' => 'required|date_format:Y-m-d',
    //         'pax' => 'required|integer|min:1',
    //         'customer' => 'required|array',
    //         'customer.name' => 'required|string',
    //         'customer.email' => 'required|email',
    //         'customer.phone' => 'required|string',
    //         'extra' => 'sometimes|array',
    //         // You may add payment token or other fields
    //     ]);

    //     $product = Product::find($data['product_id']);

    //     if (!$product) {
    //         return $this->error('Product not found', 404);
    //     }

    //     $activityApiId = $data['activity_api_id'] ?? $product->api_id;

    //     if (empty($activityApiId)) {
    //         throw ValidationException::withMessages(['activity_api_id' => 'activity_api_id is required (either on product or request)']);
    //     }

    //     $providerService = ProviderFactory::make($product->api_platform);

    //     // Optional: Re-check availability before booking (recommended)
    //     $availability = $providerService->checkAvailability($activityApiId, $data['date'], (int)$data['pax']);
    //     // Save the check as well
    //     AvailabilityCheck::create([
    //         'product_id' => $product->id,
    //         'provider' => $product->api_platform,
    //         'activity_api_id' => $activityApiId,
    //         'date' => $data['date'],
    //         'pax' => (int)$data['pax'],
    //         'available' => (bool)$availability['available'],
    //         'price' => $availability['price'],
    //         'currency' => $availability['currency'],
    //         'raw_request' => $availability['raw_request'],
    //         'raw_response' => $availability['raw_response'],
    //     ]);

    //     if (! $availability['available']) {
    //         return response()->json([
    //             'status' => false,
    //             'message' => 'Activity not available for the selected date / pax',
    //             'data' => [
    //                 'price' => $availability['price'],
    //                 'currency' => $availability['currency'],
    //             ],
    //         ], 422);
    //     }

    //     // Start DB transaction: create local booking, attempt external booking, then update
    //     return DB::transaction(function () use ($product, $activityApiId, $data, $providerService) {

    //         $booking = Booking::create([
    //             'product_id' => $product->id,
    //             'provider' => $product->api_platform,
    //             'activity_api_id' => $activityApiId,
    //             'customer' => $data['customer'],
    //             'pax' => (int)$data['pax'],
    //             'date' => $data['date'],
    //             'status' => 'pending',
    //             'raw_request' => [
    //                 'customer' => $data['customer'],
    //                 'pax' => $data['pax'],
    //                 'date' => $data['date'],
    //             ],
    //         ]);

    //         // Call provider booking
    //         $providerResp = $providerService->createBooking($activityApiId, $data['date'], (int)$data['pax'], $data['customer'], $data['extra'] ?? []);

    //         // Update booking with provider response
    //         $booking->raw_response = $providerResp['raw_response'] ?? $providerResp;
    //         $booking->external_booking_id = $providerResp['external_booking_id'] ?? null;
    //         $booking->status = $providerResp['success'] ? ($providerResp['status'] ?? 'confirmed') : 'failed';
    //         $booking->total_price = $providerResp['total_price'] ?? null;
    //         $booking->currency = $providerResp['currency'] ?? null;
    //         $booking->save();

    //         return response()->json([
    //             'status' => $providerResp['success'],
    //             'data' => [
    //                 'booking_id' => $booking->id,
    //                 'external_booking_id' => $booking->external_booking_id,
    //                 'status' => $booking->status,
    //                 'total_price' => $booking->total_price,
    //                 'currency' => $booking->currency,
    //             ],
    //         ], $providerResp['success'] ? 201 : 500);
    //     });
    // }




    /**
     * Create a booking from Bokun API data
     */
    public function createBooking(Request $request)
    {
        $request->validate([
            'cart_uuid' => 'required|string',
            'checkout_option' => 'required|string', // Example: CUSTOMER_FULL_PAYMENT
            'payment_method' => 'required|string',  // Example: CARD
        ]);

        $cartUUID = $request->cart_uuid;
        $checkoutOption = $request->checkout_option;
        $paymentMethod = $request->payment_method;

        DB::beginTransaction();

        try {
            // Step 1: Fetch cart to get current items and answers
            $cartData = $this->bokun->getCart($cartUUID);
            if (empty($cartData['items'])) {
                return response()->json(['error' => 'Cart is empty. Cannot proceed to booking.'], 422);
            }

            // Step 2: Get checkout answers/questions if needed
            $checkoutQuestions = $this->bokun->getCartQuestions($cartUUID);
            $answers = $request->input('answers', []); // Optional user answers for questions

            // Step 3: Submit checkout with cart
            $checkoutResponse = $this->bokun->submitCheckoutForCart(
                $cartUUID,
                $checkoutOption,
                $paymentMethod,
                $answers,
                $request->input('external_reference', null)
            );

            // Step 4: Store booking in local DB if checkout successful
            $bookingData = $checkoutResponse['booking'] ?? null;

            if (!$bookingData || empty($bookingData['confirmationCode'])) {
                return response()->json(['error' => 'Booking failed', 'details' => $checkoutResponse], 500);
            }

            // Step 4a: Create booking master record
            $booking = Booking::create([
                'booking_reference' => $bookingData['confirmationCode'],
                'customer_name' => $bookingData['mainContactDetails']['firstName'] . ' ' . $bookingData['mainContactDetails']['lastName'],
                'customer_email' => $bookingData['mainContactDetails']['email'] ?? null,
                'status' => $bookingData['status'] ?? 'CONFIRMED',
                'total_price' => $bookingData['totalPrice'] ?? 0,
                'currency' => $bookingData['currency'] ?? 'USD',
                'bokun_raw_data' => json_encode($bookingData),
            ]);

            // Step 4b: Store booking items / details
            foreach ($bookingData['activityBookings'] ?? [] as $item) {
                BookingDetail::create([
                    'booking_id' => $booking->id,
                    'package_id' => $item['activityId'],
                    'type' => 'activity',
                    'title' => $item['title'] ?? '',
                    'price' => $item['totalPrice'] ?? 0,
                    'date' => $item['date'] ?? null,
                    'start_time' => $item['startTime'] ?? null,
                    'quantity' => $item['passengers'] ? array_sum(array_column($item['passengers'], 'quantity')) : 1,
                    'bokun_raw_data' => json_encode($item),
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Booking successful',
                'booking_id' => $booking->id,
                'confirmation_code' => $booking->booking_reference,
                'data' => $booking
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Booking failed', 'message' => $e->getMessage()], 500);
        }
    }
}
