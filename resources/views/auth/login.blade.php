@extends('layouts.guest')

@section('content')
    <div class="mb-8">
        <h1 class="font-display text-2xl font-bold text-gray-900">Masuk</h1>
        <p class="mt-1.5 text-sm text-gray-500">Gunakan akun admin untuk mengakses panel pengelolaan.</p>
    </div>

    @if (session('status'))
        <div class="rounded border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700 mb-5">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5" x-data="loginLock({{ (int) session('login_wait', 0) }})">
        @csrf

        <div>
            <x-ui.label for="email" value="Email" />
            <x-ui.input id="email" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="nama@email.com" />
            {{-- Peringatan masa tunggu hilang sendiri saat hitung mundur 10 detik selesai --}}
            <div x-show="! lock || wait > 0">
                <x-ui.error :messages="$errors->get('email')" class="mt-2" />
            </div>
        </div>

        <x-ui.password-input name="password" label="Password" required autocomplete="current-password" placeholder="Masukkan password" />

        <x-ui.button class="w-full" x-bind:disabled="wait > 0">
            <span x-show="wait === 0">Masuk</span>
            <span x-show="wait > 0" x-cloak>Coba lagi dalam <span x-text="wait"></span> detik</span>
        </x-ui.button>
    </form>
@endsection
