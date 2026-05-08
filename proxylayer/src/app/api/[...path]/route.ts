import { NextRequest } from "next/server";
import { proxyToLaravel } from "@/lib/laravel";

/**
 * Catch-all proxy: /api/* altindaki tum istekleri Laravel'e iletir.
 * Daha spesifik route'lar (auth/login, auth/register, auth/logout) once eslesir,
 * cookie set/clear isini onlar yapar.
 */

type Ctx = { params: { path: string[] } };

export async function GET(req: NextRequest, { params }: Ctx) {
  return proxyToLaravel(req, params.path);
}

export async function POST(req: NextRequest, { params }: Ctx) {
  return proxyToLaravel(req, params.path);
}

export async function PUT(req: NextRequest, { params }: Ctx) {
  return proxyToLaravel(req, params.path);
}

export async function PATCH(req: NextRequest, { params }: Ctx) {
  return proxyToLaravel(req, params.path);
}

export async function DELETE(req: NextRequest, { params }: Ctx) {
  return proxyToLaravel(req, params.path);
}
