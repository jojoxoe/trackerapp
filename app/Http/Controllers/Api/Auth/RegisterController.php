<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Category;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function __invoke(RegisterRequest $request): JsonResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::query()->create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'currency' => 'PHP',
            ]);

            $user->settings()->create([
                'theme' => 'dark',
            ]);

            Category::provisionDefaultsForUser($user);
            PaymentMethod::provisionDefaultsForUser($user);

            return $user;
        });

        if ($request->hasSession()) {
            $request->session()->regenerate();
            auth()->login($user);
        }

        return response()->json([
            'user' => new UserResource($user->load('settings')),
        ], 201);
    }
}
