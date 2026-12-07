<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class AuthController extends Controller
{
    private function homeUrlForRole(string $role): string
    {
        return match ($role) {
            'sales' => route('sales.index'),
            'sales_canvasser' => route('canvasser.index'),
            'driver' => route('driver.deliveries'),
            'gudang' => route('warehouse.inventory'),
            default => route('pos.index'),
        };
    }

    public function showLogin()
    {
        if (Auth::check()) {
            return redirect($this->homeUrlForRole(Auth::user()->role));
        }
        return Inertia::render('Auth/Login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ]);

        $credentials['email'] = trim($credentials['email']);

        if (Auth::attempt($credentials, $request->remember ?? true)) {
            $user = Auth::user();
            if (!$user->is_active) {
                Auth::logout();
                return back()->withErrors([
                    'email' => 'Akun Anda sedang dinonaktifkan. Hubungi Admin.',
                ]);
            }

            $request->session()->regenerate();
            $request->session()->forget('url.intended');

            return redirect($this->homeUrlForRole($user->role));
        }

        return back()->withErrors([
            'email' => 'Username / Email atau password yang Anda masukkan salah.',
        ]);
    }

    public function quickLogin(Request $request)
    {
        $request->validate(['role' => 'required|string']);
        $user = User::where('role', $request->role)->first();
        if ($user) {
            Auth::login($user);
            $request->session()->regenerate();
            return redirect($this->homeUrlForRole($user->role));
        }
        return back();
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
