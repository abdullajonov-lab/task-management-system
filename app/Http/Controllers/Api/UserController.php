<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UpdateRoleRequest;
use App\Http\Requests\User\UpdateStatusRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @group Foydalanuvchilar (Admin)
 *
 * Foydalanuvchilarni boshqarish.
 */
class UserController extends Controller
{
    public function __construct(
        private UserService $userService,
    ) {}

    /**
     * Foydalanuvchilar ro'yxati
     *
     * @queryParam search string Search username/email. Example: john
     * @queryParam role string Enum: `admin`, `manager`, `user`. Example: user
     * @queryParam status string Enum: `active`, `pending`. Example: active
     */
    public function index(Request $request): JsonResponse
    {
        $result = $this->userService->list($request->only(['search', 'role', 'status']));

        return response()->json([
            'success' => true,
            'data' => UserResource::collection($result['data']),
            'meta' => $result['meta'],
        ]);
    }

    /**
     * Foydalanuvchini ko'rish
     * @urlParam user integer required Example: 3
     */
    public function show(User $user): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new UserResource($this->userService->show($user)),
        ]);
    }

    /**
     * Foydalanuvchi rolini o'zgartirish
     * @urlParam user integer required Example: 4
     * @bodyParam role string Enum: `admin`, `manager`, `user`, null. Example: user
     */
    public function updateRole(UpdateRoleRequest $request, User $user): JsonResponse
    {
        if ($request->user()->id === $user->id) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'FORBIDDEN', 'message' => "O'z rolingizni o'zgartira olmaysiz."],
            ], 403);
        }

        $user = $this->userService->updateRole($user, $request->input('role'));

        return response()->json([
            'success' => true,
            'data' => new UserResource($user),
            'message' => 'Foydalanuvchi roli yangilandi.',
        ]);
    }

    /**
     * Foydalanuvchi holatini o'zgartirish
     * @urlParam user integer required Example: 4
     * @bodyParam status string required Enum: `active`, `pending`. Example: active
     */
    public function updateStatus(UpdateStatusRequest $request, User $user): JsonResponse
    {
        if ($request->user()->id === $user->id) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'FORBIDDEN', 'message' => "O'z holatizni o'zgartira olmaysiz."],
            ], 403);
        }

        if ($request->input('status') === 'active' && !$user->role) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'VALIDATION_ERROR', 'message' => 'Foydalanuvchiga avval rol tayinlash kerak.'],
            ], 400);
        }

        $user = $this->userService->updateStatus($user, $request->input('status'));

        return response()->json([
            'success' => true,
            'data' => new UserResource($user),
            'message' => 'Foydalanuvchi holati yangilandi.',
        ]);
    }

    /**
     * Tayinlash mumkin bo'lgan foydalanuvchilar
     * @queryParam search string Search username/email. Example: john
     */
    public function assignable(Request $request): JsonResponse
    {
        $users = $this->userService->assignable($request->query('search'));

        return response()->json([
            'success' => true,
            'data' => UserResource::collection($users),
        ]);
    }
}
