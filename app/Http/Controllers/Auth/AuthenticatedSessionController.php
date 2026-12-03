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

        $intended = (string) session()->pull('url.intended', '');
        $intendedPath = parse_url($intended, PHP_URL_PATH) ?? '';

        if ($user->isAdmin()) {
            $isValidIntended = $intendedPath !== ''
                && !str_starts_with($intendedPath, '/staff')
                && !str_starts_with($intendedPath, '/notifications/poll');

            return redirect($isValidIntended ? $intended : route('dashboard', absolute: false));
        }

        $isValidIntended = $intendedPath !== ''
            && !str_starts_with($intendedPath, '/admin')
            && !str_starts_with($intendedPath, '/superadmin')
            && !str_starts_with($intendedPath, '/notifications/poll');

        return redirect($isValidIntended ? $intended : route('staff.dashboard', absolute: false));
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
