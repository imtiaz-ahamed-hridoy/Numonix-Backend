<?php

namespace App\Services\Bokun;

use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;

class BokunApiService
{
    private string $accessKey;
    private string $secretKey;
    private string $baseUrl;
    private Client $client;

    public function __construct()
    {
        $this->accessKey = config('services.bokun.access_key');
        $this->secretKey = config('services.bokun.secret_key');
        $this->baseUrl = config('services.bokun.base_url', 'https://api.bokun.io');
        $this->client = new Client(['base_uri' => $this->baseUrl]);
    }

    private function generateSignature(string $date, string $method, string $path): string
    {
        $stringToSign = $date . $this->accessKey . $method . $path;
        return base64_encode(hash_hmac('sha1', $stringToSign, $this->secretKey, true));
    }

    private function makeRequest(string $method, string $endpoint, array $query = [], array $body = []): array
    {
        $path = $endpoint;
        if (!empty($query)) {
            $path .= '?' . http_build_query($query);
        }

        $date = Carbon::now()->format('Y-m-d H:i:s');
        $signature = $this->generateSignature($date, $method, $path);

        $options = [
            'headers' => [
                'X-Bokun-Date' => $date,
                'X-Bokun-AccessKey' => $this->accessKey,
                'X-Bokun-Signature' => $signature,
                'Content-Type' => 'application/json;charset=UTF-8',
                'Accept' => 'application/json',
            ]
        ];

        if (!empty($body)) {
            $options['json'] = $body;
        }

        try {
            $response = $this->client->request($method, $path, $options);
            return json_decode($response->getBody()->getContents(), true);
        } catch (RequestException $e) {
            // Log or rethrow to handle gracefully
            $responseBody = $e->hasResponse() ? (string) $e->getResponse()->getBody() : null;
            throw new \Exception($responseBody ?: $e->getMessage());
        }
    }

    // ----- Activities -----

    public function getAllActivities(string $language = 'EN', string $currency = 'USD', int $page, int $pageSize, array $filters = []): array
    {
        $query = ['lang' => $language, 'currency' => $currency];
        $body = array_merge(['page' => $page, 'size' => $pageSize], $filters);
        return $this->makeRequest('POST', '/activity.json/search', $query, $body);
    }

    public function getActivity(string|int $activityId, string $language = 'EN', string $currency = 'USD'): array
    {
        $query = ['lang' => $language, 'currency' => $currency];
        return $this->makeRequest('GET', "/activity.json/{$activityId}", $query);
    }

    public function getAvailableDates(string|int $activityId, string $startDate, string $endDate): array
    {
        $query = ['start' => $startDate, 'end' => $endDate];
        return $this->makeRequest('GET', "/activity.json/{$activityId}/availabilities", $query);
    }

    public function getActivityByIds(string $ids, string $language = 'EN', string $currency = 'USD'): array
    {
        $query = ['ids' => $ids, 'lang' => $language, 'currency' => $currency];
        return $this->makeRequest('GET', '/activity.json/list-by-id', $query);
    }

    // ----- Cart Methods (Shopping Cart JSON) -----

    public function getCart(string $cartUUID): array
    {
        return $this->makeRequest('GET', "/cart.json/{$cartUUID}");
    }

    public function addActivityToCart(string $cartUUID, array $activityBookingRequest): array
    {
        return $this->makeRequest('POST', "/cart.json/{$cartUUID}/activity", [], $activityBookingRequest);
    }

    public function removeFromCart(string $cartUUID, string $confirmationCode): array
    {
        return $this->makeRequest('GET', "/cart.json/{$cartUUID}/remove/{$confirmationCode}");
    }

    public function applyPromoCodeToCart(string $cartUUID, string $code): array
    {
        return $this->makeRequest('GET', "/cart.json/{$cartUUID}/apply-promo-code/{$code}");
    }

    public function applyGiftCardToCart(string $cartUUID, string $code): array
    {
        return $this->makeRequest('GET', "/cart.json/{$cartUUID}/apply-gift-card/{$code}");
    }

    // ----- Question / Answers for Cart -----

    public function getCartQuestions(string $cartUUID): array
    {
        return $this->makeRequest('GET', "/question.json/shopping-cart/{$cartUUID}");
    }

    public function saveCartAnswers(string $cartUUID, array $answers): array
    {
        return $this->makeRequest('POST', "/question.json/shopping-cart/{$cartUUID}", [], $answers);
    }

    // ----- Checkout / Booking -----

    public function getCheckoutOptionsForCart(string $cartUUID, string $currency = 'USD'): array
    {
        return $this->makeRequest('GET', "/checkout.json/options/shopping-cart/{$cartUUID}", ['currency' => $currency]);
    }

    public function submitCheckoutForCart(
        string $cartUUID,
        string $checkoutOption,
        string $paymentMethod,
        array $answers = [],
        ?string $externalBookingReference = null
    ): array {
        $body = [
            'checkoutOption' => $checkoutOption,
            'paymentMethod' => $paymentMethod,
            'source' => 'SHOPPING_CART',
            'shoppingCart' => [
                'uuid' => $cartUUID,
                'bookingAnswers' => $answers,
                'externalBookingReference' => $externalBookingReference,
            ],
        ];
        return $this->makeRequest('POST', '/checkout.json/submit', [], $body);
    }

    public function getCheckoutOptionsForBookingRequest(array $bookingRequest, string $currency = 'USD'): array
    {
        return $this->makeRequest('POST', '/checkout.json/options/booking-request', ['currency' => $currency], $bookingRequest);
    }

    public function submitDirectCheckout(
        array $bookingRequest,
        string $checkoutOption,
        string $paymentMethod
    ): array {
        $body = [
            'checkoutOption' => $checkoutOption,
            'paymentMethod' => $paymentMethod,
            'source' => 'DIRECT_REQUEST',
            'directBooking' => $bookingRequest,
        ];
        return $this->makeRequest('POST', '/checkout.json/submit', [], $body);
    }

    public function confirmReservedBooking(string $confirmationCode, array $bookingConfirmationDto): array
    {
        return $this->makeRequest('POST', "/checkout.json/confirm-reserved/{$confirmationCode}", [], $bookingConfirmationDto);
    }

    public function abortReservedBooking(string $bookingConfirmationCode): array
    {
        return $this->makeRequest('POST', "/booking.json/{$bookingConfirmationCode}/abort-reserved");
    }

    // ----- Question / Answers for Booking -----

    public function getBookingQuestions(int $bookingId): array
    {
        return $this->makeRequest('GET', "/question.json/booking/{$bookingId}");
    }

    public function saveBookingAnswers(int $bookingId, array $answers): array
    {
        return $this->makeRequest('POST', "/question.json/booking/{$bookingId}", [], $answers);
    }

    public function getActivityBookingQuestions(int $bookingId): array
    {
        return $this->makeRequest('GET', "/question.json/activity-booking/{$bookingId}");
    }

    public function saveActivityBookingAnswers(array $answers): array
    {
        return $this->makeRequest('POST', "/question.json/activity-booking", [], $answers);
    }
}
