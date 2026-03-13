<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CurrencyResource;
use App\Models\Currency;
use App\Models\ExchangeRate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CurrencyController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CurrencyResource::collection(
            Currency::query()->active()->orderBy('code')->get()
        );
    }

    public function convert(Request $request): JsonResponse
    {
        $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'from' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
            'to' => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
        ]);

        $converted = ExchangeRate::convert(
            (float) $request->query('amount'),
            $request->query('from'),
            $request->query('to')
        );

        if ($converted === null) {
            return response()->json([
                'message' => 'Exchange rate not available.',
            ], 404);
        }

        return response()->json([
            'amount' => (float) $request->query('amount'),
            'from' => $request->query('from'),
            'to' => $request->query('to'),
            'converted' => $converted,
        ]);
    }
}