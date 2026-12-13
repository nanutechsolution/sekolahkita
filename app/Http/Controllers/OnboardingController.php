<?php

namespace App\Http\Controllers;

use App\Services\OnboardingService;
use Illuminate\Http\Request;

class OnboardingController extends Controller
{
    public function create()
    {
        return view('onboarding');
    }

    public function store(Request $request, OnboardingService $onboarding)
    {
        $data = $request->validate([
            'foundation_name' => ['required', 'string', 'max:120'],
            'school_name' => ['required', 'string', 'max:120'],
            'level' => ['required', 'in:sd,smp,sma,smk,lainnya'],
            'admin_name' => ['required', 'string', 'max:120'],
            'admin_email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
            'plan_slug' => ['nullable', 'string', 'max:60'],
        ]);

        $foundation = $onboarding->register($data);

        return redirect()->route('login')
            ->with('success', 'Yayasan dan sekolah pertama berhasil dibuat dengan trial 14 hari. Silakan masuk dengan akun admin yayasan yang baru dibuat.');
    }
}
