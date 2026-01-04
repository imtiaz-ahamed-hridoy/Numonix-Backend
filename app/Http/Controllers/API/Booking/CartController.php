<?php

namespace App\Http\Controllers\API\Booking;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\Bokun\BokunApiService;

class CartController extends Controller
{
    private BokunApiService $bokun;

    public function __construct(BokunApiService $bokun)
    {
        $this->bokun = $bokun;
    }

    public function getCart(Request $request)
    {
        $request->validate(['cart_uuid' => 'required|string']);
        $cart = $this->bokun->getCart($request->cart_uuid);

        return response()->json(['message' => 'Cart fetched successfully', 'data' => $cart]);
    }

    public function addToCart(Request $request)
    {
        $request->validate([
            'cart_uuid' => 'required|string',
            'activity_id' => 'required|integer',
            'date' => 'required|date',
            'start_time_id' => 'required|integer',
            'passengers' => 'required|array|min:1'
        ]);

        $activityBookingRequest = [
            'activityId' => $request->activity_id,
            'date' => $request->date,
            'startTimeId' => $request->start_time_id,
            'passengers' => $request->passengers,
            'language' => $request->input('language', 'EN'),
            'currency' => $request->input('currency', 'USD')
        ];

        $cartItem = $this->bokun->addActivityToCart($request->cart_uuid, $activityBookingRequest);

        return response()->json(['message' => 'Activity added to cart successfully', 'data' => $cartItem]);
    }

    public function removeFromCart(Request $request)
    {
        $request->validate([
            'cart_uuid' => 'required|string',
            'confirmation_code' => 'required|string'
        ]);

        $result = $this->bokun->removeFromCart($request->cart_uuid, $request->confirmation_code);
        return response()->json(['message' => 'Item removed from cart successfully', 'data' => $result]);
    }

    public function applyPromoCode(Request $request)
    {
        $request->validate(['cart_uuid' => 'required|string', 'promo_code' => 'required|string']);
        $result = $this->bokun->applyPromoCodeToCart($request->cart_uuid, $request->promo_code);

        return response()->json(['message' => 'Promo code applied successfully', 'data' => $result]);
    }

    public function applyGiftCard(Request $request)
    {
        $request->validate(['cart_uuid' => 'required|string', 'gift_card_code' => 'required|string']);
        $result = $this->bokun->applyGiftCardToCart($request->cart_uuid, $request->gift_card_code);

        return response()->json(['message' => 'Gift card applied successfully', 'data' => $result]);
    }

    public function getCartQuestions(Request $request)
    {
        $request->validate(['cart_uuid' => 'required|string']);
        $questions = $this->bokun->getCartQuestions($request->cart_uuid);

        return response()->json(['message' => 'Cart questions fetched successfully', 'data' => $questions]);
    }

    public function saveCartAnswers(Request $request)
    {
        $request->validate(['cart_uuid' => 'required|string', 'answers' => 'required|array|min:1']);
        $result = $this->bokun->saveCartAnswers($request->cart_uuid, $request->answers);

        return response()->json(['message' => 'Cart answers saved successfully', 'data' => $result]);
    }
}
