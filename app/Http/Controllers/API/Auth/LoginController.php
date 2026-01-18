<?php

namespace App\Http\Controllers\API\Auth;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Requests\API\Auth\{ChangePasswordRequest, LoginRequest, UpdateProfileRequest};
use App\Services\Auth\AuthFacade;
use App\Traits\ApiResponse;

class LoginController extends Controller
{
    use ApiResponse;

    public AuthFacade $authFacade;

    public function __construct(AuthFacade $authFacade)
    {
        $this->authFacade = $authFacade;
    }

    public function login(LoginRequest $request)
    {
        return $this->authFacade->login($request->email, $request->password);
    }

    public function logout(Request $request)
    {
        return $this->authFacade->logout($request);
    }

    public function logoutAll(Request $request)
    {
        return $this->authFacade->logoutAll($request);
    }

    public function changePassword(ChangePasswordRequest $request)
    {
        return $this->authFacade->changePassword($request);
    }
}
