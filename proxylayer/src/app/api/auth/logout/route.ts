import { cookies } from "next/headers";
import { NextResponse } from "next/server";
import { AUTH_COOKIE, LARAVEL_URL } from "@/lib/laravel";

export async function POST() {
  const token = cookies().get(AUTH_COOKIE)?.value;

  if (token) {
    // Laravel'de token'i blacklist'e at — best effort, hata olursa cookie yine de temizlenir
    await fetch(`${LARAVEL_URL}/api/auth/logout`, {
      method: "POST",
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: "application/json",
      },
      cache: "no-store",
    }).catch(() => undefined);
  }

  const response = NextResponse.json({ message: "Cikis yapildi" });
  response.cookies.delete(AUTH_COOKIE);
  return response;
}
