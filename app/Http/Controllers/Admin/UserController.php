<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        $users = User::latest()->paginate(15);

        return response()->json([
            'data' => UserResource::collection($users)->resolve(),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function updateRole(Request $request, User $user): JsonResponse
    {
        abort_if($user->isAdmin(), 422, 'Administrator roles cannot be changed here.');
        $user->update($request->validate(['role' => ['required', 'in:staff,customer']]));

        return response()->json(['data' => UserResource::make($user->fresh())]);
    }

    public function disable(User $user): JsonResponse
    {
        $user->update(['is_active' => false]);

        return response()->json([
            'message' => 'User disabled successfully.',
            'data' => UserResource::make($user->fresh()),
        ]);
    }

    public function enable(User $user): JsonResponse
    {
        $user->update(['is_active' => true]);

        return response()->json([
            'message' => 'User enabled successfully.',
            'data' => UserResource::make($user->fresh()),
        ]);
    }
}
