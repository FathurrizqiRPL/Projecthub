@extends('layouts.guest')

@section('content')
    <div class="mb-7">
        <p class="text-sm font-semibold text-red-600">Keamanan akun</p>
        <h2 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">
            Daftarkan email Anda
        </h2>
        <p class="mt-2 text-sm leading-6 text-slate-500">
            Masukkan alamat email aktif. Kami akan mengirim kode OTP untuk memverifikasi akun sebelum Anda melanjutkan.
        </p>
    </div>

    @if (session('success'))
        <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    <form method="POST" action="{{ route('logout') }}" class="mb-5">
        @csrf
        <button
            type="submit"
            class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-red-600"
        >
            <span aria-hidden="true">&larr;</span>
            Kembali ke halaman login
        </button>
    </form>

    <form method="POST" action="{{ route('email.setup.store') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Alamat email')" />
            <x-text-input
                id="email"
                name="email"
                type="email"
                class="mt-2 block w-full"
                :value="old('email', $user->email)"
                required
                autofocus
                autocomplete="email"
                placeholder="nama@email.com"
            />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">
            {{ $user->email ? 'Kirim atau ubah email' : 'Kirim kode OTP' }}
        </x-primary-button>
    </form>

    @if ($user->email)
        <div class="mt-8 border-t border-slate-200 pt-6">
            <p class="mb-4 text-sm leading-6 text-slate-500">
                Masukkan kode 6 angka yang dikirim ke
                <span class="font-semibold text-slate-700">{{ $user->email }}</span>.
                Kode berlaku selama 10 menit.
            </p>

            <form method="POST" action="{{ route('email.setup.verify') }}" class="space-y-5">
                @csrf

                <div>
                    <x-input-label for="code" :value="__('Kode OTP')" />
                    <x-text-input
                        id="code"
                        name="code"
                        type="text"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        class="mt-2 block w-full"
                        :value="old('code')"
                        required
                        autocomplete="one-time-code"
                        placeholder="123456"
                    />
                    <x-input-error :messages="$errors->get('code')" class="mt-2" />
                </div>

                <x-primary-button class="w-full">
                    Verifikasi email
                </x-primary-button>
            </form>

            <form method="POST" action="{{ route('email.setup.resend') }}" class="mt-4">
                @csrf
                <button
                    type="submit"
                    class="w-full text-center text-sm font-semibold text-red-600 transition hover:text-red-700"
                >
                    Kirim ulang kode OTP
                </button>
            </form>
        </div>
    @endif
@endsection
