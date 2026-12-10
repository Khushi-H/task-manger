<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

/**
 * Handy for demos: shows whether MySQL and Redis are connected.
 */
class StatusController extends Controller
{
    public function __invoke()
    {
        $checks = [];

        try {
            $version = DB::selectOne('select version() as v');
            $checks['MySQL'] = ['ok' => true, 'info' => 'Connected (version '.($version->v ?? '?').')'];
        } catch (Throwable $e) {
            try {
                DB::selectOne('select 1');
                $checks['Database'] = ['ok' => true, 'info' => 'Connected ('.config('database.default').')'];
            } catch (Throwable $e2) {
                $checks['Database'] = ['ok' => false, 'info' => $e2->getMessage()];
            }
        }

        try {
            Redis::connection()->ping();
            $checks['Redis'] = ['ok' => true, 'info' => 'PONG from '.config('database.redis.default.host')];
        } catch (Throwable $e) {
            $checks['Redis'] = ['ok' => false, 'info' => $e->getMessage()];
        }

        return view('status', [
            'checks' => $checks,
            'config' => [
                'App environment' => config('app.env'),
                'PHP version' => PHP_VERSION,
                'Laravel version' => app()->version(),
                'DB connection' => config('database.default'),
                'Cache store' => config('cache.default'),
                'Session driver' => config('session.driver'),
            ],
        ]);
    }
}
