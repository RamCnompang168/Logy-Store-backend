<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Address\AddressRequest;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $addresses = $request->user()->addresses()->latest()->get();

        return response()->json([
            'data' => AddressResource::collection($addresses)->resolve(),
        ]);
    }

    public function store(AddressRequest $request): JsonResponse
    {
        $address = DB::transaction(function () use ($request) {
            if ($request->boolean('is_default')) {
                $request->user()->addresses()->update(['is_default' => false]);
            }

            return $request->user()->addresses()->create($request->validated());
        });

        return response()->json([
            'message' => 'Address created successfully.',
            'data' => AddressResource::make($address),
        ], 201);
    }

    public function update(AddressRequest $request, Address $address): JsonResponse
    {
        $this->authorizeAddress($request, $address);

        $address = DB::transaction(function () use ($request, $address) {
            if ($request->boolean('is_default')) {
                $request->user()->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
            }

            $address->update($request->validated());

            return $address->refresh();
        });

        return response()->json([
            'message' => 'Address updated successfully.',
            'data' => AddressResource::make($address),
        ]);
    }

    public function destroy(Request $request, Address $address): JsonResponse
    {
        $this->authorizeAddress($request, $address);
        $address->delete();

        return response()->json([
            'message' => 'Address deleted successfully.',
        ]);
    }

    private function authorizeAddress(Request $request, Address $address): void
    {
        abort_unless($address->user_id === $request->user()->id, 403, 'This address does not belong to you.');
    }
}
