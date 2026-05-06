<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExchangeRate;
use App\Services\ExchangeRateService;
use Illuminate\Http\JsonResponse;

class ExchangeRateController extends Controller
{
    public function __construct(private readonly ExchangeRateService $rates)
    {
    }

    /**
     * @OA\Get(
     *     path="/api/exchange-rates",
     *     tags={"ExchangeRates"},
     *     summary="Guncel kurlar + son 30 gun gecmis",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK", @OA\JsonContent(
     *         @OA\Property(property="rates", type="object",
     *             @OA\Property(property="TRY", type="number", example=1.0),
     *             @OA\Property(property="USD", type="number", example=0.031),
     *             @OA\Property(property="EUR", type="number", example=0.029)
     *         ),
     *         @OA\Property(property="history", type="array", @OA\Items(
     *             @OA\Property(property="base_currency",   type="string", example="TRY"),
     *             @OA\Property(property="target_currency", type="string", example="USD"),
     *             @OA\Property(property="rate",            type="number"),
     *             @OA\Property(property="rate_date",       type="string", format="date")
     *         ))
     *     )),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function index(): JsonResponse
    {
        return response()->json([
            'rates'   => $this->rates->currentRates(),
            'history' => ExchangeRate::query()
                ->orderByDesc('rate_date')
                ->limit(30)
                ->get(),
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/exchange-rates/refresh",
     *     tags={"ExchangeRates"},
     *     summary="Harici API'den kurlari yeniden cek",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Guncellendi"),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function refresh(): JsonResponse
    {
        $rates = $this->rates->fetchAndStore();

        return response()->json([
            'message' => 'Kurlar guncellendi',
            'rates'   => $rates,
        ]);
    }
}
