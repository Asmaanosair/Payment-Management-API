<?php

namespace App\Http\Controllers\API\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

class RegisterController extends Controller
{
    /**
     * @param RegisterRequest $request
     * @return JsonResponse
     */
    public function __invoke(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->validated());

        $token = JWTAuth::fromUser($user);

        return $this->created(
            data: [
                'user'  => new UserResource($user),
                'token' => $token,
                'type'  => 'bearer',
                'ttl'   => config('jwt.ttl') . ' minutes',
            ],
            message: 'Registration successful.'
        );
    }
}
