<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminTrackerAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $adminId = $request->session()->get('vendor_tracker_admin_id');

        $validUser = $adminId
            ? DB::table('users')
                ->where('id', $adminId)
                ->where('role', 'admin')
                ->where('is_active', 1)
                ->exists()
            : false;

        if ($request->session()->get('vendor_tracker_admin') !== true || ! $validUser) {
            $request->session()->forget([
                'vendor_tracker_admin',
                'vendor_tracker_admin_id',
                'vendor_tracker_admin_name',
                'vendor_tracker_admin_email',
                'vendor_tracker_admin_login_at',
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Sesi admin berakhir. Silakan login ulang.',
                ], 401);
            }

            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->route('tracker.login');
        }

        return $next($request);
    }
}