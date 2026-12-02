<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', Rules\Password::defaults()],
        ]);

        // Two-role consolidation: admin@* or @slogistix.id -> admin, others (e.g. staf@logistix.id) -> staff_logistic
        $email = strtolower($request->email);
        $isAdminEmail = str_starts_with($email, 'admin@') || str_ends_with($email, '@slogistix.id');
        $role = $isAdminEmail ? User::ROLE_ADMIN : User::ROLE_STAFF_LOGISTIC;

        $user = User::create([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'email' => $email,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'jabatan' => $role,
            'role' => $role,
            'is_approved' => false,
        ]);

        event(new Registered($user));

        ActivityLog::create([
            'user_id' => $user->id,
            'role' => $role,
            'action' => 'register',
            'module' => 'auth',
            'description' => "Pendaftaran baru {$user->full_name} ({$role}) menunggu persetujuan Admin",
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('register')->with([
            'menunggu_acc' => true,
            'nama_user' => $user->first_name,
            'email_user' => $user->email,
        ]);
    }

    public function approveUser($id)
    {
        $user = User::findOrFail($id);
        $user->update(['is_approved' => true]);

        ActivityLog::record('approve_user', 'users', "Admin menyetujui akses akun {$user->full_name} ({$user->email})", $user);

        return redirect()->back()->with('success', 'User berhasil di-ACC!');
    }

    public function checkApproval($email)
    {
        $user = User::where('email', $email)->first();

        return response()->json([
            'is_approved' => $user ? (bool) $user->is_approved : false,
        ]);
    }
}
