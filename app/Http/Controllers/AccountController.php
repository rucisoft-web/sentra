<?php

namespace App\Http\Controllers;

use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Akun saya: ganti kata sandi sendiri (mis. setelah menerima kata sandi sementara dari IT Admin). */
class AccountController extends Controller
{
    public function edit(Request $request)
    {
        return view('account.password', ['user' => $request->user()]);
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:10|confirmed|different:current_password',
        ], [], ['current_password' => 'kata sandi lama', 'password' => 'kata sandi baru']);
        $user = $request->user();
        if (! Hash::check($data['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Kata sandi lama salah.']);
        }
        $user->update(['password' => $data['password']]);
        AuditLogger::log('admin.user_updated', $user, 'Pengguna mengganti kata sandinya sendiri');
        return back()->with('success', 'Kata sandi berhasil diganti.');
    }
}
