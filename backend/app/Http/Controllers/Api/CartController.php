<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\ExchangeRateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    public function __construct(private readonly ExchangeRateService $rates)
    {
    }

    /**
     * @OA\Get(
     *     path="/api/cart",
     *     tags={"Cart"},
     *     summary="Mevcut kullanicinin sepetini gosterir",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK", @OA\JsonContent(ref="#/components/schemas/Cart")),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function show(): JsonResponse
    {
        $cart = $this->cart()->load('items.product');

        return response()->json($this->present($cart));
    }

    /**
     * @OA\Post(
     *     path="/api/cart/items",
     *     tags={"Cart"},
     *     summary="Sepete urun ekle (varsa miktari arttir)",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"product_id"},
     *         @OA\Property(property="product_id", type="integer", example=1),
     *         @OA\Property(property="quantity",   type="integer", example=2, default=1)
     *     )),
     *     @OA\Response(response=200, description="OK", @OA\JsonContent(ref="#/components/schemas/Cart")),
     *     @OA\Response(response=422, description="Yetersiz stok / dogrulama hatasi"),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function addItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity'   => ['nullable', 'integer', 'min:1'],
        ]);

        $qty = $data['quantity'] ?? 1;

        $cart = $this->cart();
        $product = Product::findOrFail($data['product_id']);

        DB::transaction(function () use ($cart, $product, $qty) {
            $item = CartItem::firstOrNew([
                'cart_id'    => $cart->id,
                'product_id' => $product->id,
            ]);

            $newQty = ($item->quantity ?? 0) + $qty;

            if ($newQty > $product->stock) {
                abort(422, 'Yetersiz stok');
            }

            $item->quantity = $newQty;
            $item->added_at ??= now();
            $item->save();
        });

        return response()->json($this->present($cart->fresh()->load('items.product')));
    }

    /**
     * @OA\Patch(
     *     path="/api/cart/items/{item}",
     *     tags={"Cart"},
     *     summary="Sepet ogesinin miktarini guncelle",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="item", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"quantity"},
     *         @OA\Property(property="quantity", type="integer", example=3)
     *     )),
     *     @OA\Response(response=200, description="OK", @OA\JsonContent(ref="#/components/schemas/Cart")),
     *     @OA\Response(response=403, description="Erisim yok"),
     *     @OA\Response(response=422, description="Yetersiz stok"),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function updateItem(Request $request, CartItem $item): JsonResponse
    {
        $this->authorizeItem($item);

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        if ($data['quantity'] > $item->product->stock) {
            abort(422, 'Yetersiz stok');
        }

        $item->update(['quantity' => $data['quantity']]);

        return response()->json($this->present($this->cart()->load('items.product')));
    }

    /**
     * @OA\Delete(
     *     path="/api/cart/items/{item}",
     *     tags={"Cart"},
     *     summary="Sepetten urunu cikar",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="item", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK", @OA\JsonContent(ref="#/components/schemas/Cart")),
     *     @OA\Response(response=403, description="Erisim yok"),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function removeItem(CartItem $item): JsonResponse
    {
        $this->authorizeItem($item);
        $item->delete();

        return response()->json($this->present($this->cart()->load('items.product')));
    }

    /**
     * @OA\Delete(
     *     path="/api/cart",
     *     tags={"Cart"},
     *     summary="Sepeti tamamen bosalt",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Bosaltildi"),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function clear(): JsonResponse
    {
        $this->cart()->items()->delete();

        return response()->json(['message' => 'Sepet bosaltildi']);
    }

    private function cart(): Cart
    {
        return Cart::firstOrCreate(['user_id' => auth('api')->id()]);
    }

    private function authorizeItem(CartItem $item): void
    {
        if ($item->cart->user_id !== auth('api')->id()) {
            abort(403, 'Bu sepet ogesine erisim yok');
        }
    }

    private function present(Cart $cart): array
    {
        $totalTry = $cart->totalPrice();

        return [
            'id'         => $cart->id,
            'user_id'    => $cart->user_id,
            'items'      => $cart->items->map(fn (CartItem $i) => [
                'id'         => $i->id,
                'product_id' => $i->product_id,
                'name'       => $i->product->name,
                'quantity'   => $i->quantity,
                'unit_price' => (float) $i->product->price,
                'subtotal'   => round($i->quantity * $i->product->price, 2),
            ]),
            'total'      => round($totalTry, 2),
            'currencies' => $this->rates->convertAll($totalTry),
        ];
    }
}
