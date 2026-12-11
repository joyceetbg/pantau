<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MonitorCheck;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

/**
 * Pengganti cron untuk hosting gratis tanpa scheduler.
 * Dipanggil oleh GitHub Actions (lihat .github/workflows/cron.yml).
 */
class CronController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $token = (string) config('pantau.cron_token');

        // Endpoint "tidak ada" jika token belum diset, agar tidak bisa ditebak.
        abort_if($token === '', 404);
        abort_unless(hash_equals($token, (string) $request->bearerToken()), 403);

        Artisan::call('monitors:dispatch');
        $dispatch = trim(Artisan::output());

        // Pembersihan data lama cukup sekali sehari.
        $pruned = Cache::add('cron:pruned', true, now()->addDay())
            ? MonitorCheck::where('checked_at', '<', now()->subDays(31))->delete()
            : 0;

        return response()->json([
            'dispatch' => $dispatch,
            'pruned' => $pruned,
            'ran_at' => now()->toIso8601String(),
        ]);
    }
}
