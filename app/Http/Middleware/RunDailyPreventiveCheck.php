<?php

namespace App\Http\Middleware;

use App\Services\PreventiveService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs the preventive maintenance check on the first page opened each day. XAMPP on
 * Windows has no cron, so alerts must not depend on a scheduled job being set up.
 */
class RunDailyPreventiveCheck
{
    public function __construct(private PreventiveService $preventive) {}

    public function handle(Request $request, Closure $next): Response
    {
        $key = DB::getDatabaseName().':preventive-check:'.today()->toDateString();

        if (Cache::add($key, true, now()->endOfDay())) {
            // A failed check is logged and tried again on the next page; the user still gets this one.
            rescue(fn () => $this->preventive->checkAll(), fn () => Cache::forget($key));
        }

        return $next($request);
    }
}
