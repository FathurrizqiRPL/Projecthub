@extends('layouts.guest')

@section('content')
    <div class="mb-7">
        <p class="text-sm font-semibold text-red-600">
            Selamat datang kembali
        </p>

        <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">
            Masuk ke ProjectHub
        </h2>

        <p class="mt-2 text-sm leading-6 text-slate-500">
            Gunakan Nama pengguna dan Kata sandi akun Anda untuk masuk.
        </p>
    </div>

    @if (session('status'))
        <div role="alert" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="username" value="Nama pengguna" />
            <x-text-input
                id="username"
                name="username"
                type="text"
                class="mt-2 block w-full"
                :value="old('username')"
                required
                autofocus
                autocomplete="username"
                placeholder="Masukkan Nama pengguna Anda"
            />
            <x-input-error :messages="$errors->get('username')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input
                id="password"
                name="password"
                type="password"
                class="mt-2 block w-full"
                required
                autocomplete="current-password"
                placeholder="Masukkan Kata sandi"
            />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <button
            type="submit"
            class="flex w-full items-center justify-center rounded-xl bg-red-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2"
        >
            Masuk
        </button>
    </form>
@endsection
