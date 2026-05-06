<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ExchangeRateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(private readonly ExchangeRateService $rates)
    {
    }

    /**
     * @OA\Get(
     *     path="/api/products",
     *     tags={"Products"},
     *     summary="Urunleri listele (sayfalanmis). Default: sadece aktif. Admin with_inactive=1 ile pasifleri de gorebilir.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer", default=15, maximum=100)),
     *     @OA\Parameter(name="with_inactive", in="query", required=false, description="Sadece admin: pasif urunleri de listele (1)", @OA\Schema(type="integer", enum={0,1})),
     *     @OA\Response(response=200, description="OK", @OA\JsonContent(
     *         @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Product")),
     *         @OA\Property(property="current_page", type="integer"),
     *         @OA\Property(property="total", type="integer")
     *     )),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min((int) $request->query('per_page', 15), 100);

        $query = Product::query()->orderByDesc('id');

        // Pasif urunleri sadece admin gorebilir, talep ettiginde
        $includeInactive = $request->boolean('with_inactive')
            && auth('api')->user()?->isAdmin();

        if (! $includeInactive) {
            $query->where('is_active', true);
        }

        $products = $query->paginate($perPage);
        $products->getCollection()->transform(fn (Product $p) => $this->withCurrencies($p));

        return response()->json($products);
    }

    /**
     * @OA\Get(
     *     path="/api/products/{product}",
     *     tags={"Products"},
     *     summary="Urun detayi",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="product", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK", @OA\JsonContent(ref="#/components/schemas/Product")),
     *     @OA\Response(response=404, description="Bulunamadi"),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function show(Product $product): JsonResponse
    {
        return response()->json($this->withCurrencies($product));
    }

    /**
     * @OA\Post(
     *     path="/api/products",
     *     tags={"Products"},
     *     summary="Yeni urun ekle (sadece admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"name","price","stock"},
     *         @OA\Property(property="name",        type="string",  example="Klavye"),
     *         @OA\Property(property="description", type="string",  example="Mekanik klavye"),
     *         @OA\Property(property="price",       type="number",  example=1499.90),
     *         @OA\Property(property="stock",       type="integer", example=25),
     *         @OA\Property(property="is_active",   type="boolean", example=true)
     *     )),
     *     @OA\Response(response=201, description="Olusturuldu", @OA\JsonContent(ref="#/components/schemas/Product")),
     *     @OA\Response(response=422, description="Dogrulama hatasi"),
     *     @OA\Response(response=403, description="Admin yetkisi gerekli"),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'price'       => ['required', 'numeric', 'min:0'],
            'stock'       => ['required', 'integer', 'min:0'],
            'is_active'   => ['sometimes', 'boolean'],
        ]);

        $product = Product::create($data);

        return response()->json($this->withCurrencies($product), 201);
    }

    /**
     * @OA\Patch(
     *     path="/api/products/{product}",
     *     tags={"Products"},
     *     summary="Urunu guncelle (sadece admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="product", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(@OA\JsonContent(
     *         @OA\Property(property="name",        type="string"),
     *         @OA\Property(property="description", type="string"),
     *         @OA\Property(property="price",       type="number"),
     *         @OA\Property(property="stock",       type="integer"),
     *         @OA\Property(property="is_active",   type="boolean")
     *     )),
     *     @OA\Response(response=200, description="OK", @OA\JsonContent(ref="#/components/schemas/Product")),
     *     @OA\Response(response=404, description="Bulunamadi"),
     *     @OA\Response(response=403, description="Admin yetkisi gerekli"),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function update(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'name'        => ['sometimes', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'price'       => ['sometimes', 'numeric', 'min:0'],
            'stock'       => ['sometimes', 'integer', 'min:0'],
            'is_active'   => ['sometimes', 'boolean'],
        ]);

        $product->update($data);

        return response()->json($this->withCurrencies($product->fresh()));
    }

    /**
     * @OA\Delete(
     *     path="/api/products/{product}",
     *     tags={"Products"},
     *     summary="Urunu sil (sadece admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="product", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Silindi"),
     *     @OA\Response(response=404, description="Bulunamadi"),
     *     @OA\Response(response=403, description="Admin yetkisi gerekli"),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json(['message' => 'Urun silindi']);
    }

    private function withCurrencies(Product $product): array
    {
        return array_merge($product->toArray(), [
            'prices' => $this->rates->convertAll((float) $product->price),
        ]);
    }
}
