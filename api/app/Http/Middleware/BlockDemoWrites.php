<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun demo publik bersifat hanya-baca agar datanya tetap rapi untuk pengunjung berikutnya.
 */
class BlockDemoWrites
{
    public function handle(Request $request, Closure $next): Response
    {
        if (
            $request->user()?->email === config('pantau.demo_email')
            && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
        ) {
            return response()->json([
                'message' => 'Akun demo hanya untuk melihat-lihat. Daftar akun gratis untuk menambah atau mengubah monitor.',
            ], 403);
        }

        return $next($request);
    }
}
