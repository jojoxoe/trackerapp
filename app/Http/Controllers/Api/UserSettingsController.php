<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingsRequest;
use App\Http\Resources\UserSettingResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserSettingsController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $settings = $request->user()->settings;

        if (! $settings) {
            $settings = $request->user()->settings()->create(['theme' => 'dark']);
        }

        return response()->json([
            'settings' => new UserSettingResource($settings),
        ]);
    }

    public function update(UpdateSettingsRequest $request): JsonResponse
    {
        $settings = $request->user()->settings;

        if (! $settings) {
            $settings = $request->user()->settings()->create($request->validated());
        } else {
            $settings->update($request->validated());
        }

        return response()->json([
            'settings' => new UserSettingResource($settings->fresh()),
        ]);
    }
}