<?php

namespace App\Http\Controllers;

/**
 * @OA\Info(
 *     version="1.0.0",
 *     title="E-Ticaret API",
 *     description="JWT korumali e-ticaret REST API. Tum uclar (register/login disinda) Bearer token gerektirir.",
 *     @OA\Contact(email="dev@example.com")
 * )
 *
 * @OA\Server(
 *     url=L5_SWAGGER_CONST_HOST,
 *     description="Local sunucu"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT"
 * )
 *
 * @OA\Tag(name="Auth",          description="Kullanici yonetimi: kayit, giris, cikis")
 * @OA\Tag(name="Products",      description="Urun CRUD")
 * @OA\Tag(name="Cart",          description="Sepet islemleri")
 * @OA\Tag(name="Orders",        description="Siparis olusturma ve durum yonetimi")
 * @OA\Tag(name="ExchangeRates", description="Doviz kuru entegrasyonu")
 *
 * @OA\Schema(
 *     schema="User",
 *     @OA\Property(property="id",    type="integer", example=1),
 *     @OA\Property(property="name",  type="string",  example="Samet"),
 *     @OA\Property(property="email", type="string",  format="email", example="samet@test.com"),
 *     @OA\Property(property="role",  type="string",  enum={"admin","user"}, example="user")
 * )
 *
 * @OA\Schema(
 *     schema="Product",
 *     @OA\Property(property="id",          type="integer", example=1),
 *     @OA\Property(property="name",        type="string",  example="Klavye"),
 *     @OA\Property(property="description", type="string",  example="Mekanik klavye"),
 *     @OA\Property(property="price",       type="number",  format="float", example=1499.90),
 *     @OA\Property(property="stock",       type="integer", example=25),
 *     @OA\Property(property="is_active",   type="boolean", example=true),
 *     @OA\Property(property="prices",      type="object",
 *         @OA\Property(property="TRY", type="number", example=1499.90),
 *         @OA\Property(property="USD", type="number", example=46.50),
 *         @OA\Property(property="EUR", type="number", example=43.20)
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="CartItem",
 *     @OA\Property(property="id",         type="integer", example=10),
 *     @OA\Property(property="product_id", type="integer", example=1),
 *     @OA\Property(property="name",       type="string",  example="Klavye"),
 *     @OA\Property(property="quantity",   type="integer", example=2),
 *     @OA\Property(property="unit_price", type="number",  example=1499.90),
 *     @OA\Property(property="subtotal",   type="number",  example=2999.80)
 * )
 *
 * @OA\Schema(
 *     schema="Cart",
 *     @OA\Property(property="id",      type="integer", example=1),
 *     @OA\Property(property="user_id", type="integer", example=1),
 *     @OA\Property(property="items",   type="array", @OA\Items(ref="#/components/schemas/CartItem")),
 *     @OA\Property(property="total",   type="number", example=2999.80),
 *     @OA\Property(property="currencies", type="object",
 *         @OA\Property(property="TRY", type="number", example=2999.80),
 *         @OA\Property(property="USD", type="number", example=92.99),
 *         @OA\Property(property="EUR", type="number", example=86.40)
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="Order",
 *     @OA\Property(property="id",          type="integer", example=1),
 *     @OA\Property(property="user_id",     type="integer", example=1),
 *     @OA\Property(property="total_price", type="number",  example=2999.80),
 *     @OA\Property(property="currency",    type="string",  enum={"TRY","USD","EUR"}, example="TRY"),
 *     @OA\Property(property="status",      type="string",  enum={"beklemede","tamamlandi","iptal"}, example="beklemede"),
 *     @OA\Property(property="items",       type="array",   @OA\Items(
 *         @OA\Property(property="id",         type="integer"),
 *         @OA\Property(property="product_id", type="integer"),
 *         @OA\Property(property="quantity",   type="integer"),
 *         @OA\Property(property="unit_price", type="number")
 *     ))
 * )
 *
 * @OA\Schema(
 *     schema="TokenResponse",
 *     @OA\Property(property="access_token", type="string", example="eyJ0eXAiOiJKV1Qi..."),
 *     @OA\Property(property="token_type",   type="string", example="bearer"),
 *     @OA\Property(property="expires_in",   type="integer", example=3600),
 *     @OA\Property(property="user", ref="#/components/schemas/User")
 * )
 */
abstract class Controller
{
}
