const PROXY_URL = process.env.PROXY_URL ?? "http://127.0.0.1:3000";

/** @type {import('next').NextConfig} */
const nextConfig = {
  reactStrictMode: true,
  poweredByHeader: false,

  async rewrites() {
    return [
      {
        source: "/api/:path*",
        destination: `${PROXY_URL}/api/:path*`,
      },
    ];
  },
};

export default nextConfig;
