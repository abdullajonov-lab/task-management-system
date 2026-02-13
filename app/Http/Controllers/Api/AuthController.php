<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\GoogleTokenRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\SendCodeRequest;
use App\Http\Requests\Auth\VerifyCodeRequest;
use App\Http\Resources\UserResource;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;

/**
 * @group Autentifikatsiya
 *
 * Ro'yxatdan o'tish, tizimga kirish va chiqish endpointlari.
 */
class AuthController extends Controller
{
    public function __construct(
        private AuthService $authService,
        private UserRepository $userRepository,
    ) {}

    /**
     * Ro'yxatdan o'tish
     *
     * Yangi foydalanuvchi yaratadi. Hisob `pending` holatda bo'ladi — admin tasdiqlashi kerak.
     *
     * @unauthenticated
     *
     * @bodyParam username string required Foydalanuvchi nomi. Min 3, max 255, unique. Example: newuser
     * @bodyParam email string required Email manzil. Unique. Example: newuser@mail.com
     * @bodyParam password string required Parol. Min 6 belgi. Example: secret123
     * @bodyParam password_confirmation string required Parolni tasdiqlash. Example: secret123
     *
     * @response 201 {
     *   "success": true,
     *   "message": "Ro'yxatdan o'tdingiz. Administrator sizga rol tayinlashini kuting.",
     *   "data": {
     *     "id": 6,
     *     "username": "newuser",
     *     "email": "newuser@mail.com",
     *     "role": null,
     *     "status": "pending",
     *     "avatar_initial": "N",
     *     "created_at": "2024-02-10T12:00:00.000000Z"
     *   }
     * }
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->authService->register($request->validated());

        return response()->json([
            'success' => true,
            'message' => "Ro'yxatdan o'tdingiz. Administrator sizga rol tayinlashini kuting.",
            'data' => new UserResource($user),
        ], 201);
    }

    /**
     * Parol bilan kirish
     *
     * Foydalanuvchi nomi yoki email + parol bilan tizimga kirish.
     *
     * @unauthenticated
     *
     * @bodyParam login string required Foydalanuvchi nomi yoki email. Example: admin
     * @bodyParam password string required Parol. Example: password
     *
     * @response 200 {
     *   "success": true,
     *   "data": {
     *     "token": "1|abc123def456...",
     *     "user": {
     *       "id": 1,
     *       "username": "admin",
     *       "email": "admin@company.com",
     *       "role": "admin",
     *       "status": "active",
     *       "avatar_initial": "A",
     *       "created_at": "2024-01-28T10:00:00.000000Z"
     *     }
     *   }
     * }
     * @response 401 {
     *   "success": false,
     *   "error": {"code": "INVALID_CREDENTIALS", "message": "Foydalanuvchi nomi yoki parol noto'g'ri."}
     * }
     * @response 403 {
     *   "success": false,
     *   "error": {"code": "ACCOUNT_PENDING", "message": "Hisobingiz hali tasdiqlanmagan. Administrator bilan bog'laning."}
     * }
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = $this->authService->attemptLogin(
            $request->input('login'),
            $request->input('password'),
        );

        if (!$user) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'INVALID_CREDENTIALS',
                    'message' => "Foydalanuvchi nomi yoki parol noto'g'ri.",
                ],
            ], 401);
        }

        if (!$user->canLogin()) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'ACCOUNT_PENDING',
                    'message' => "Hisobingiz hali tasdiqlanmagan. Administrator bilan bog'laning.",
                ],
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $this->authService->createToken($user),
                'user' => new UserResource($user),
            ],
        ]);
    }

    /**
     * Email kod yuborish
     *
     * @unauthenticated
     * @bodyParam email string required Foydalanuvchi email manzili. Example: admin@company.com
     * @response 200 {"success": true, "message": "Tasdiqlash kodi emailingizga yuborildi."}
     */
    public function sendCode(SendCodeRequest $request): JsonResponse
    {
        $user = $this->userRepository->findByEmail($request->input('email'));

        if (!$user->canLogin()) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'ACCOUNT_PENDING',
                    'message' => "Hisobingiz hali tasdiqlanmagan. Administrator bilan bog'laning.",
                ],
            ], 403);
        }

        $this->authService->generateEmailCode($request->input('email'));

        return response()->json([
            'success' => true,
            'message' => 'Tasdiqlash kodi emailingizga yuborildi.',
        ]);
    }

    /**
     * Email kodni tasdiqlash
     *
     * @unauthenticated
     * @bodyParam email string required Foydalanuvchi email manzili. Example: admin@company.com
     * @bodyParam code string required 6 raqamli tasdiqlash kodi. Example: 123456
     * @response 200 {"success": true, "data": {"token": "2|xyz789...", "user": {}}}
     * @response 400 {"success": false, "error": {"code": "CODE_INVALID", "message": "Tasdiqlash kodi noto'g'ri yoki muddati o'tgan."}}
     */
    public function verifyCode(VerifyCodeRequest $request): JsonResponse
    {
        $verified = $this->authService->verifyEmailCode(
            $request->input('email'),
            $request->input('code'),
        );

        if (!$verified) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'CODE_INVALID',
                    "message" => "Tasdiqlash kodi noto'g'ri yoki muddati o'tgan.",
                ],
            ], 400);
        }

        $user = $this->userRepository->findByEmail($request->input('email'));

        if (!$user->canLogin()) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'ACCOUNT_PENDING',
                    'message' => "Hisobingiz hali tasdiqlanmagan. Administrator bilan bog'laning.",
                ],
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $this->authService->createToken($user),
                'user' => new UserResource($user),
            ],
        ]);
    }

    /**
     * Google OAuth - Redirect URL olish
     *
     * @unauthenticated
     * @response 200 {"success": true, "data": {"redirect_url": "https://accounts.google.com/..."}}
     */
    public function googleRedirect(): JsonResponse
    {
        $url = Socialite::driver('google')->stateless()->redirect()->getTargetUrl();

        return response()->json([
            'success' => true,
            'data' => ['redirect_url' => $url],
        ]);
    }

    /**
     * Google OAuth - Callback
     * @unauthenticated
     */
    public function googleCallback(): JsonResponse
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_CREDENTIALS', 'message' => 'Google autentifikatsiyasi muvaffaqiyatsiz.'],
            ], 401);
        }

        return $this->handleGoogleAuth($googleUser);
    }

    /**
     * Google OAuth - Token bilan kirish (SPA)
     * @unauthenticated
     * @bodyParam token string required Google OAuth access token. Example: ya29.a0AfH6SM...
     */
    public function googleToken(GoogleTokenRequest $request): JsonResponse
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->userFromToken($request->input('token'));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_CREDENTIALS', 'message' => "Google token noto'g'ri."],
            ], 401);
        }

        return $this->handleGoogleAuth($googleUser);
    }

    private function handleGoogleAuth($googleUser): JsonResponse
    {
        $user = $this->authService->handleGoogleUser($googleUser);

        if (!$user->canLogin()) {
            $isNew = $user->wasRecentlyCreated;

            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'ACCOUNT_PENDING',
                    'message' => $isNew
                        ? 'Hisob yaratildi. Administrator sizga rol tayinlashini kuting.'
                        : "Hisobingiz hali tasdiqlanmagan. Administrator bilan bog'laning.",
                ],
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'token' => $this->authService->createToken($user),
                'user' => new UserResource($user),
            ],
        ]);
    }

    /**
     * Tizimdan chiqish
     * @response 200 {"success": true, "message": "Tizimdan muvaffaqiyatli chiqdingiz."}
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tizimdan muvaffaqiyatli chiqdingiz.',
        ]);
    }

    /**
     * Joriy foydalanuvchi
     * @response 200 {"success": true, "data": {}}
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new UserResource($request->user()),
        ]);
    }
}
