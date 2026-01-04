<?php

namespace App\Http\Controllers\API\Booking;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Services\Bokun\BokunApiService;
use App\Models\{Booking, BookingDetail};

class BookingController extends Controller
{
    private BokunApiService $bokun;

    public function __construct(BokunApiService $bokun)
    {
        $this->bokun = $bokun;
    }

    public function create(Request $request)
    {
        $request->validate([
            'booking_type' => 'required|string|in:cart,direct',
            'checkout_option' => 'required|string',
            'payment_method' => 'required|string',
        ]);

        DB::beginTransaction();
        try {
            if ($request->booking_type === 'cart') {
                return $this->handleCartBooking($request);
            }
            if ($request->booking_type === 'direct') {
                return $this->handleDirectBooking($request);
            }
            return response()->json(['error' => 'Invalid booking type'], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Booking failed', 'message' => $e->getMessage()], 500);
        }
    }

    private function handleCartBooking(Request $request)
    {
        $request->validate(['cart_uuid' => 'required|string', 'answers' => 'nullable|array']);
        $cartData = $this->bokun->getCart($request->cart_uuid);

        if (empty($cartData['items'])) {
            return response()->json(['error' => 'Cart is empty. Cannot proceed.'], 422);
        }

        $checkoutResponse = $this->bokun->submitCheckoutForCart(
            $request->cart_uuid,
            $request->checkout_option,
            $request->payment_method,
            $request->input('answers', []),
            $request->input('external_reference', null)
        );

        return $this->storeBookingData($checkoutResponse);
    }

    private function handleDirectBooking(Request $request)
    {

        
        $request->validate([
            'main_contact' => 'required|array',
            'main_contact.first_name' => 'required|string',
            'main_contact.last_name' => 'required|string',
            'main_contact.email' => 'required|email',
            'activities' => 'required|array|min:1',
            'activities.*.activity_id' => 'required|integer',
            'activities.*.date' => 'required|date',
            'activities.*.start_time_id' => 'required|integer',
            'activities.*.passengers' => 'required|array|min:1',
            'promo_code' => 'nullable|string'
        ]);

        $checkoutResponse = $this->bokun->submitDirectCheckout(
            [
                'mainContactDetails' => $request->main_contact,
                'activityBookingRequests' => $request->activities,
                'promoCode' => $request->promo_code ?? null
            ],
            $request->checkout_option,
            $request->payment_method
        );

        return $this->storeBookingData($checkoutResponse);
    }

    private function storeBookingData(array $checkoutResponse)
    {
        $bookingData = $checkoutResponse['booking'] ?? null;
        if (!$bookingData || empty($bookingData['confirmationCode'])) {
            throw new \Exception('Booking failed: ' . json_encode($checkoutResponse));
        }

        $booking = Booking::create([
            'booking_reference' => $bookingData['confirmationCode'],
            'customer_name' => $bookingData['mainContactDetails']['firstName'] . ' ' . $bookingData['mainContactDetails']['lastName'],
            'customer_email' => $bookingData['mainContactDetails']['email'] ?? null,
            'status' => $bookingData['status'] ?? 'CONFIRMED',
            'total_price' => $bookingData['totalPrice'] ?? 0,
            'currency' => $bookingData['currency'] ?? 'USD',
            'bokun_raw_data' => json_encode($bookingData),
        ]);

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
    }

    public function index()
    {
        $bookings = Booking::with('details')->latest()->get();
        return response()->json($bookings);
    }

    public function show($id)
    {
        $booking = Booking::with('details')->findOrFail($id);
        return response()->json($booking);
    }
}
