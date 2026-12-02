<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return back()->withErrors(['email' => 'Email atau password salah.']);
        }

        if (!$user->is_approved) {
            return back()->withErrors(['email' => 'Akun belum di-ACC oleh Admin. Mohon tunggu.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        ActivityLog::record('login', 'auth', "{$user->full_name} ({$user->role}) masuk ke sistem", $user);

        if ($user->isAdmin()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        return redirect()->intended(route('staff.dashboard', absolute: false));
    }

    public function destroy(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            $user = Auth::user();
            ActivityLog::record('logout', 'auth', "{$user->full_name} keluar dari sistem", $user);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
