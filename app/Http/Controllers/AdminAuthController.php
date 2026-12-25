<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminAuthController extends Controller
{
    public function showLogin()
    {
        if (session('vendor_tracker_admin_id')) {
            return redirect()->route('tracker.admin');
        }

        return view('tracker.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($credentials['email']));

        $user = DB::table('users')
            ->whereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (! $user || ! (bool) $user->is_active || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Email atau password admin tidak valid, atau akun nonaktif.',
                ]);
        }

        if ($user->role !== 'admin') {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Akun ini tidak memiliki akses Admin Workspace.',
                ]);
        }

        $request->session()->regenerate();
        $request->session()->put('vendor_tracker_admin', true);
        $request->session()->put('vendor_tracker_admin_id', $user->id);
        $request->session()->put('vendor_tracker_admin_name', $user->name);
        $request->session()->put('vendor_tracker_admin_email', $user->email);
        $request->session()->put('vendor_tracker_admin_login_at', now()->toIso8601String());

        $intended = $request->session()->pull('url.intended', route('tracker.admin'));

        return redirect($intended)->with('success', 'Berhasil masuk ke Admin Workspace.');
    }

    public function logout(Request $request)
    {
        $request->session()->forget([
            'vendor_tracker_admin',
            'vendor_tracker_admin_id',
            'vendor_tracker_admin_name',
            'vendor_tracker_admin_email',
            'vendor_tracker_admin_login_at',
        ]);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('tracker.executive')->with('success', 'Sesi admin telah ditutup.');
    }
}