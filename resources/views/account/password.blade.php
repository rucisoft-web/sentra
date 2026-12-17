@extends('layouts.app')
@section('title', 'Akun Saya')
@section('header')
    <div class="section-title">Akun saya</div>
    <h1 class="text-2xl font-bold text-marun-800">Ganti kata sandi</h1>
    <p class="text-sm text-slate-500">{{ $user->name }} · {{ $user->email }} · {{ $user->roleLabel() }}</p>
@endsection
@section('content')
<form method="POST" action="{{ route('account.password.update') }}" class="card card-accent border-l-gold-500 p-6 max-w-md space-y-4">
    @csrf @method('PUT')
    <div><label class="label">Kata sandi lama</label><input type="password" name="current_password" class="input" required autocomplete="current-password"></div>
    <div><label class="label">Kata sandi baru (min. 10 karakter)</label><input type="password" name="password" class="input" required minlength="10" autocomplete="new-password"></div>
    <div><label class="label">Ulangi kata sandi baru</label><input type="password" name="password_confirmation" class="input" required minlength="10" autocomplete="new-password"></div>
    <button class="btn btn-primary">Simpan kata sandi</button>
    <p class="text-xs text-slate-500">Lupa kata sandi? Hubungi IT Admin untuk dibuatkan kata sandi sementara.</p>
</form>
@endsection
