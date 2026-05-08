import { cookies } from "next/headers";
import { NextRequest, NextResponse } from "next/server";

export const LARAVEL_URL =
  process.env.LARAVEL_API_URL ?? "http://127.0.0.1:8000";

export const AUTH_COOKIE = process.env.AUTH_COOKIE_NAME ?? "auth_token";

/**
 * Frontend'den gelen body'i Laravel'e iletmek icin string olarak okur.
 * GET/HEAD'de body olmaz.
 */
async function readBody(req: NextRequest): Promise<string | undefined> {
  if (req.method === "GET" || req.method === "HEAD") return undefined;
  const text = await req.text();
  return text.length > 0 ? text : undefined;
}

function buildHeaders(req: NextRequest, token: string | undefined): Headers {
  const h = new Headers();
  h.set("Accept", "application/json");

  const ct = req.headers.get("content-type");
  if (ct) h.set("Content-Type", ct);

  if (token) h.set("Authorization", `Bearer ${token}`);

  return h;
}

/**
 * Tum /api/* isteklerini Laravel'e iletir.
 * - JWT cookie'den okunur, Authorization header'ina cevrilir
 * - Frontend JWT'yi gormez (httpOnly cookie)
 */
export async function proxyToLaravel(
  req: NextRequest,
  pathSegments: string[],
): Promise<NextResponse> {
  const path = pathSegments.join("/");
  const url = new URL(`/api/${path}`, LARAVEL_URL);
  url.search = req.nextUrl.search;

  const token = cookies().get(AUTH_COOKIE)?.value;

  const init: RequestInit = {
    method: req.method,
    headers: buildHeaders(req, token),
    body: await readBody(req),
    cache: "no-store",
  };

  let upstream: Response;
  try {
    upstream = await fetch(url, init);
  } catch (err) {
    return NextResponse.json(
      { message: "Proxy: upstream API'ye ulasilamadi", detail: String(err) },
      { status: 502 },
    );
  }

  const responseBody = await upstream.text();
  const contentType =
    upstream.headers.get("content-type") ?? "application/json";

  const response = new NextResponse(responseBody, {
    status: upstream.status,
    headers: { "Content-Type": contentType },
  });

  // Token expired/invalid -> cookie'yi temizle
  if (upstream.status === 401 && token) {
    response.cookies.delete(AUTH_COOKIE);
  }

  return response;
}

/**
 * Login/register cevabindan token'i alip httpOnly cookie'ye yazar
 * ve frontend'e access_token DAHIL OLMADAN guvenli payload doner.
 */
export function buildAuthResponse(
  data: {
    access_token: string;
    expires_in: number;
    token_type?: string;
    user?: unknown;
  },
  status = 200,
): NextResponse {
  const response = NextResponse.json(
    { user: data.user, expires_in: data.expires_in },
    { status },
  );

  response.cookies.set({
    name: AUTH_COOKIE,
    value: data.access_token,
    httpOnly: true,
    secure: process.env.NODE_ENV === "production",
    sameSite: "lax",
    path: "/",
    maxAge: data.expires_in,
  });

  return response;
}
