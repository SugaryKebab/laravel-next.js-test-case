import { NextRequest, NextResponse } from "next/server";
import { LARAVEL_URL, buildAuthResponse } from "@/lib/laravel";

export async function POST(req: NextRequest) {
  const body = await req.text();

  const upstream = await fetch(`${LARAVEL_URL}/api/auth/register`, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      Accept: "application/json",
    },
    body,
    cache: "no-store",
  });

  const data = await upstream.json().catch(() => ({}));

  if (!upstream.ok) {
    return NextResponse.json(data, { status: upstream.status });
  }

  return buildAuthResponse(data, 201);
}
