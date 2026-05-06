<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/auth/register",
     *     tags={"Auth"},
     *     summary="Yeni kullanici kaydi",
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"name","email","password"},
     *         @OA\Property(property="name",     type="string", example="Samet"),
     *         @OA\Property(property="email",    type="string", format="email", example="samet@test.com"),
     *         @OA\Property(property="password", type="string", format="password", minLength=6, example="sifre123")
     *     )),
     *     @OA\Response(response=201, description="Kayit basarili", @OA\JsonContent(ref="#/components/schemas/TokenResponse")),
     *     @OA\Response(response=422, description="Dogrulama hatasi")
     * )
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:6'],
        ]);

        // Acik kayit her zaman 'user' rolu — istek body'sinden role override edilemez
        $user = User::create($data + ['role' => User::ROLE_USER]);
        $token = JWTAuth::fromUser($user);

        return $this->tokenResponse($token, $user, 201);
    }

    /**
     * @OA\Post(
     *     path="/api/auth/login",
     *     tags={"Auth"},
     *     summary="Giris yap, JWT al",
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"email","password"},
     *         @OA\Property(property="email",    type="string", format="email", example="samet@test.com"),
     *         @OA\Property(property="password", type="string", format="password", example="sifre123")
     *     )),
     *     @OA\Response(response=200, description="Basarili", @OA\JsonContent(ref="#/components/schemas/TokenResponse")),
     *     @OA\Response(response=401, description="Gecersiz kimlik bilgileri")
     * )
     */
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! $token = auth('api')->attempt($credentials)) {
            return response()->json(['message' => 'Gecersiz kimlik bilgileri'], 401);
        }

        return $this->tokenResponse($token, auth('api')->user());
    }

    /**
     * @OA\Get(
     *     path="/api/auth/me",
     *     tags={"Auth"},
     *     summary="Mevcut kullaniciyi getir",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK", @OA\JsonContent(ref="#/components/schemas/User")),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function me(): JsonResponse
    {
        return response()->json(auth('api')->user());
    }

    /**
     * @OA\Post(
     *     path="/api/auth/logout",
     *     tags={"Auth"},
     *     summary="Cikis yap (token'i blacklist'e at)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Cikis yapildi"),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json(['message' => 'Cikis yapildi']);
    }

    /**
     * @OA\Post(
     *     path="/api/auth/refresh",
     *     tags={"Auth"},
     *     summary="Token yenile",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK", @OA\JsonContent(ref="#/components/schemas/TokenResponse")),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function refresh(): JsonResponse
    {
        $token = auth('api')->refresh();

        return $this->tokenResponse($token, auth('api')->user());
    }

    private function tokenResponse(string $token, $user, int $status = 200): JsonResponse
    {
        return response()->json([
            'access_token' => $token,
            'token_type'   => 'bearer',
            'expires_in'   => auth('api')->factory()->getTTL() * 60,
            'user'         => $user,
        ], $status);
    }
}
