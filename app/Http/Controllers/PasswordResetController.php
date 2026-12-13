<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class PasswordResetController extends Controller
{
    public function showForgot()
    {
        return view('auth.lupa-sandi');
    }

    public function sendLink(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        // Always answer generically to avoid account enumeration.
        Password::sendResetLink($request->only('email'));

        return back()->with('success', 'Bila email terdaftar, tautan reset kata sandi telah dikirim. Periksa kotak masuk (termasuk folder spam).');
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset-sandi', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $data,
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.')
            : back()->withErrors(['email' => 'Tautan reset tidak berlaku atau sudah kedaluwarsa. Minta tautan baru.'])->onlyInput('email');
    }
}
