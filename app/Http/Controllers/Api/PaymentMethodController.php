<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePaymentMethodRequest;
use App\Http\Requests\UpdatePaymentMethodRequest;
use App\Http\Resources\PaymentMethodResource;
use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PaymentMethodController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        PaymentMethod::provisionDefaultsForUser($request->user());

        $methods = PaymentMethod::query()
            ->where('user_id', $request->user()->id)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return PaymentMethodResource::collection($methods);
    }

    public function store(StorePaymentMethodRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (! empty($data['is_default'])) {
            $request->user()->paymentMethods()->update(['is_default' => false]);
        }

        $method = $request->user()->paymentMethods()->create($data);

        return response()->json([
            'payment_method' => new PaymentMethodResource($method),
        ], 201);
    }

    public function update(UpdatePaymentMethodRequest $request, PaymentMethod $paymentMethod): JsonResponse
    {
        $this->authorize('update', $paymentMethod);

        $data = $request->validated();

        if (! empty($data['is_default'])) {
            $request->user()->paymentMethods()
                ->where('id', '!=', $paymentMethod->id)
                ->update(['is_default' => false]);
        }

        $paymentMethod->update($data);

        return response()->json([
            'payment_method' => new PaymentMethodResource($paymentMethod->fresh()),
        ]);
    }

    public function destroy(PaymentMethod $paymentMethod): JsonResponse
    {
        $this->authorize('delete', $paymentMethod);

        $paymentMethod->delete();

        return response()->json(null, 204);
    }
}
