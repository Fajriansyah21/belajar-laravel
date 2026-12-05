<?php

namespace App\Http\Controllers;

use App\Models\PendaftaranMahasiswa;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $application = PendaftaranMahasiswa::where('user_id', auth()->id())->first();
            if ($application && $application->status !== PendaftaranMahasiswa::STATUS_DISETUJUI) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                throw ValidationException::withMessages([
                    'email' => ['Akun belum dapat digunakan. Pendaftaran masih menunggu verifikasi atau telah ditolak.'],
                ]);
            }

            return redirect()->intended(auth()->user()->firstAccessibleMenuUrl());
        }

        throw ValidationException::withMessages([
            'email' => ['Email atau password salah.'],
        ]);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
