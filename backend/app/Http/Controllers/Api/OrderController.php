<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\ExchangeRateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private readonly ExchangeRateService $rates)
    {
    }

    /**
     * @OA\Get(
     *     path="/api/orders",
     *     tags={"Orders"},
     *     summary="Siparisler (sayfalanmis). Admin: tum kullanicilarin siparisleri. Normal user: kendi siparisleri.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK", @OA\JsonContent(
     *         @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Order"))
     *     )),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function index(): JsonResponse
    {
        $user = auth('api')->user();

        $query = Order::query()
            ->with(['items.product', 'user:id,name,email,role'])
            ->orderByDesc('id');

        if (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        return response()->json($query->paginate(15));
    }

    /**
     * @OA\Get(
     *     path="/api/orders/{order}",
     *     tags={"Orders"},
     *     summary="Siparis detayi",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="order", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK", @OA\JsonContent(ref="#/components/schemas/Order")),
     *     @OA\Response(response=403, description="Erisim yok"),
     *     @OA\Response(response=404, description="Bulunamadi"),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function show(Order $order): JsonResponse
    {
        $this->authorizeOrder($order);

        return response()->json($order->load('items.product'));
    }

    /**
     * @OA\Post(
     *     path="/api/orders",
     *     tags={"Orders"},
     *     summary="Sepetten yeni siparis olustur (stok dusulur, sepet bosaltilir)",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(@OA\JsonContent(
     *         @OA\Property(property="currency", type="string", enum={"TRY","USD","EUR"}, default="TRY")
     *     )),
     *     @OA\Response(response=201, description="Olusturuldu", @OA\JsonContent(ref="#/components/schemas/Order")),
     *     @OA\Response(response=422, description="Sepet bos / yetersiz stok"),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'currency' => ['nullable', 'string', Rule::in(['TRY', 'USD', 'EUR'])],
        ]);

        $currency = $data['currency'] ?? 'TRY';
        $userId = auth('api')->id();

        $cart = Cart::with('items.product')->where('user_id', $userId)->first();

        if (! $cart || $cart->items->isEmpty()) {
            return response()->json(['message' => 'Sepet bos'], 422);
        }

        $order = DB::transaction(function () use ($cart, $userId, $currency) {
            $totalTry = 0.0;
            $itemsPayload = [];

            foreach ($cart->items as $item) {
                /** @var Product $product */
                $product = $item->product;

                if ($item->quantity > $product->stock) {
                    abort(422, "Yetersiz stok: {$product->name}");
                }

                $itemsPayload[] = [
                    'product_id' => $product->id,
                    'quantity'   => $item->quantity,
                    'unit_price' => $product->price,
                ];

                $totalTry += $item->quantity * (float) $product->price;

                $product->decrement('stock', $item->quantity);
            }

            $totalConverted = $this->rates->convert($totalTry, $currency);

            $order = Order::create([
                'user_id'     => $userId,
                'total_price' => $totalConverted,
                'currency'    => $currency,
                'status'      => Order::STATUS_PENDING,
            ]);

            foreach ($itemsPayload as $payload) {
                OrderItem::create($payload + ['order_id' => $order->id]);
            }

            $cart->items()->delete();

            return $order;
        });

        return response()->json($order->load('items.product'), 201);
    }

    /**
     * @OA\Patch(
     *     path="/api/orders/{order}/status",
     *     tags={"Orders"},
     *     summary="Siparis durumunu guncelle",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="order", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         required={"status"},
     *         @OA\Property(property="status", type="string", enum={"beklemede","tamamlandi","iptal"})
     *     )),
     *     @OA\Response(response=200, description="OK", @OA\JsonContent(ref="#/components/schemas/Order")),
     *     @OA\Response(response=403, description="Erisim yok"),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOrder($order);

        $data = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
        ]);

        $newStatus = $data['status'];
        $oldStatus = $order->status;

        DB::transaction(function () use ($order, $newStatus, $oldStatus) {
            $toCancelled   = $newStatus === Order::STATUS_CANCELLED && $oldStatus !== Order::STATUS_CANCELLED;
            $fromCancelled = $oldStatus === Order::STATUS_CANCELLED && $newStatus !== Order::STATUS_CANCELLED;

            if ($toCancelled) {
                // iptal'e gecis: stok geri yukle
                foreach ($order->items as $item) {
                    $item->product()->increment('stock', $item->quantity);
                }
            } elseif ($fromCancelled) {
                // iptal'den geri donus: stok yeniden dus (yetersizse 422)
                foreach ($order->items as $item) {
                    $product = $item->product()->lockForUpdate()->first();
                    if ($product->stock < $item->quantity) {
                        abort(422, "Yetersiz stok: {$product->name} (mevcut: {$product->stock}, gereken: {$item->quantity})");
                    }
                    $product->decrement('stock', $item->quantity);
                }
            }

            $order->update(['status' => $newStatus]);
        });

        return response()->json($order->fresh());
    }

    /**
     * @OA\Delete(
     *     path="/api/orders/{order}",
     *     tags={"Orders"},
     *     summary="Siparisi iptal et (stok geri yuklenir)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="order", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Iptal edildi", @OA\JsonContent(ref="#/components/schemas/Order")),
     *     @OA\Response(response=422, description="Tamamlanmis siparis iptal edilemez"),
     *     @OA\Response(response=403, description="Erisim yok"),
     *     @OA\Response(response=401, description="Yetkisiz")
     * )
     */
    public function cancel(Order $order): JsonResponse
    {
        $this->authorizeOrder($order);

        if ($order->status === Order::STATUS_COMPLETED) {
            return response()->json(['message' => 'Tamamlanmis siparis iptal edilemez'], 422);
        }

        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                $item->product()->increment('stock', $item->quantity);
            }
            $order->update(['status' => Order::STATUS_CANCELLED]);
        });

        return response()->json($order->fresh());
    }

    private function authorizeOrder(Order $order): void
    {
        $user = auth('api')->user();

        if ($user->isAdmin()) {
            return;
        }

        if ($order->user_id !== $user->id) {
            abort(403, 'Bu siparise erisim yok');
        }
    }
}
