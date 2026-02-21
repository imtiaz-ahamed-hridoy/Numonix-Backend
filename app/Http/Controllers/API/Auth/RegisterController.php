<?php

namespace App\Http\Controllers\API\Auth;

use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\Auth\{EmailVerifyRequest, ForgotPasswordRequest, RegistrationRequest, ResendOTPRequest, ResetPasswordRequest, VerifyOTPRequest};
use App\Services\Auth\AuthFacade;
use App\Traits\{ApiResponse, HasApiException};
use Exception;
use Throwable;

class RegisterController extends Controller
{
    use ApiResponse, HasApiException;

    protected AuthFacade $authFacade;

    /**
     * RegisterController constructor.
     */
    public function __construct(
        AuthFacade $authFacade
    ) {
        $this->authFacade = $authFacade;
    }

    /**
     * Handle user registration
     */
    public function register(RegistrationRequest $request): JsonResponse
    {
        try {
            $result = $this->authFacade->registerUser($request->validated());
            return $this->success('Registration completed successfully. Please verify your email.', [
                'user' => $result['user'],
                'otp'  => (config('app.env') === 'local') ? ($result['otp'] ?? null) : null,
            ], 201);
        } catch (Exception | Throwable $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Resend OTP to user
     */
    public function resendEmailVerifyOTP(ResendOTPRequest $request): JsonResponse
    {
        try {
            // Find user by email and send OTP to email
            $result = $this->authFacade->sendVerificationOtp($request->email);
            if (! $result['status']) {
                return $this->error($result['message'], $result['code']);
            }

            // Send a successful response
            $otp = (config('app.env') === 'local') ? ($result['otp'] ?? null) : null;
            return $this->success('A new verification code has been sent to your email.', [
                'otp' => $otp
            ]);
        } catch (Exception | Throwable $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Verify user email with OTP
     */
    public function verifyEmail(EmailVerifyRequest $request): JsonResponse
    {
        try {
            // Verify OTP and update email verification status
            $verification = $this->authFacade->verifyEmail($request->email, $request->otp);

            if ($verification['status']) {
                return $this->success($verification['message'], [
                    'token_type' => 'Bearer',
                    'token'      => $verification['token'],
                    'user'       => $verification['user'],
                ]);
            }

            return $this->error($verification['message'], $verification['code']);
        } catch (Exception | Throwable $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Handle forgot password request by sending an OTP
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        try {
            // send forget password otp
            $otp = $this->authFacade->processForgotPassword($request->email);

            // return successful response
            $otp_code = (config('app.env') === 'local') ? $otp : null;
            return $this->success('Password reset OTP has been sent to your email.', [
                'otp' => $otp_code
            ]);
        } catch (Exception | Throwable $e) {
            // handle exception
            return $this->handleException($e);
        }
    }

    /**
     * Verify an OTP for password reset.
     *
     * @param  VerifyOTPRequest  $request  The validated request containing email and OTP
     * @return JsonResponse The response with success/error message and token
     */
    public function verifyForgotPasswordOTP(VerifyOTPRequest $request): JsonResponse
    {
        try {
            $result = $this->authFacade->verifyPasswordResetOtp(
                $request->email,
                $request->otp
            );

            if ($result['status']) {
                return $this->ok(
                    $result['message'],
                    [
                        'token' => $result['token'],
                        'expired_in' => '15 minutes',
                    ]
                );
            }

            return $this->error($result['message'], $result['code']);
        } catch (Exception | Throwable $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Reset a user's password using a valid token
     *
     * @param  ResetPasswordRequest  $request  Contains validated email, token, and new password
     * @return JsonResponse Returns success or error response
     *
     * @throws Exception When an unexpected error occurs during password reset
     */
    public function resetPassword(ResetPasswordRequest $request)
    {
        try {
            $result = $this->authFacade->resetPassword(
                $request->email,
                $request->password,
                $request->token
            );

            if ($result['status']) {
                return $this->ok('Your password has been successfully reset.');
            }

            return $this->error(
                $result['message'] ?? 'Failed to reset password',
                $result['code'] ?? 400
            );
        } catch (Exception | Throwable $e) {
            return $this->handleException($e);
        }
    }
}
