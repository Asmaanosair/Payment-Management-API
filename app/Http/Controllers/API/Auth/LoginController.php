<?php

namespace App\Http\Controllers\API\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class LoginController extends Controller
{
    /**
     * @param LoginRequest $request
     * @return JsonResponse
     */
    public function __invoke(LoginRequest $request): JsonResponse
    {
        $token = JWTAuth::attempt(
            $request->only('email', 'password')
        );
        if (! $token) {
            return $this->unauthorized('Invalid credentials.');
        }
        return $this->success(
            data: [
                'user'  => new UserResource(auth()->user()),
                'token' => $token,
                'type'  => 'bearer',
                'ttl'   => config('jwt.ttl') . ' minutes',
            ],
            message: 'Login successful.'
        );
    }
}
