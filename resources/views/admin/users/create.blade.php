@extends('layouts.admin')

@section('title', 'Tambah Pengguna')
@section('header', 'Tambah Pengguna')

@section('content')
<div class="mx-auto max-w-4xl">
    <div class="mb-6">
        <a
            href="{{ route('admin.users.index') }}"
            class="text-sm font-medium text-slate-500
                   transition hover:text-red-600"
        >
            ← Kembali ke Kelola Pengguna
        </a>
    </div>

    <div
        class="rounded-2xl border border-slate-200
               bg-[#fffdfa] p-6 shadow-sm lg:p-8"
    >
        <div class="mb-7">
            <h2 class="text-lg font-bold text-slate-900">
                Buat Akun Pengguna
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Buat akun untuk Manajer proyek atau Karyawan.
                Kata sandi sementara akan dibuat otomatis oleh sistem.
            </p>
        </div>

        <form
            method="POST"
            action="{{ route('admin.users.store') }}"
            class="space-y-6"
        >
            @csrf

            <div class="grid gap-6 md:grid-cols-2">

                <div>
                    <x-input-label
                        for="name"
                        value="Nama Lengkap"
                    />

                    <x-text-input
                        id="name"
                        name="name"
                        type="text"
                        class="mt-2 block w-full"
                        :value="old('name')"
                        required
                        autofocus
                        placeholder="Masukkan nama lengkap"
                    />

                    <x-input-error
                        :messages="$errors->get('name')"
                        class="mt-2"
                    />
                </div>

                <div>
                    <x-input-label
                        for="username"
                        value="Nama pengguna"
                    />

                    <x-text-input
                        id="username"
                        name="username"
                        type="text"
                        class="mt-2 block w-full"
                        :value="old('username')"
                        required
                        autocomplete="off"
                        placeholder="contoh: andi.pratama"
                    />

                    <x-input-error
                        :messages="$errors->get('username')"
                        class="mt-2"
                    />

                    <p class="mt-2 text-xs text-slate-400">
                        Nama pengguna digunakan untuk Masuk.
                    </p>
                </div>

                <div>
                    <x-input-label
                        for="email"
                        value="Alamat email (opsional)"
                    />

                    <x-text-input
                        id="email"
                        name="email"
                        type="email"
                        class="mt-2 block w-full"
                        :value="old('email')"
                        placeholder="contoh@email.com"
                    />

                    <x-input-error
                        :messages="$errors->get('email')"
                        class="mt-2"
                    />
                    <p class="mt-2 text-xs text-slate-400">
                        Email akun hanya dapat diatur oleh administrator dan tidak diverifikasi melalui email.
                    </p>
                </div>

                <div>
                    <x-input-label
                        for="role"
                        value="Role"
                    />

                    <select
                        id="role"
                        name="role"
                        required
                        class="mt-2 block w-full rounded-md
                               border-slate-300 bg-white
                               text-slate-900 shadow-sm
                               focus:border-red-500
                               focus:ring-red-500"
                    >
                        <option value="">
                            Pilih role
                        </option>

                        <option
                            value="project_manager"
                            @selected(
                                old('role') === 'project_manager'
                            )
                        >
                            Manajer proyek
                        </option>

                        <option
                            value="employee"
                            @selected(
                                old('role') === 'employee'
                            )
                        >
                            Karyawan
                        </option>
                    </select>

                    <x-input-error
                        :messages="$errors->get('role')"
                        class="mt-2"
                    />
                </div>

                <div>
                    <x-input-label
                        for="department_id"
                        value="Departemen"
                    />

                    <select
                        id="department_id"
                        name="department_id"
                        required
                        class="mt-2 block w-full rounded-md border-slate-300 bg-white text-slate-900 shadow-sm focus:border-red-500 focus:ring-red-500"
                    >
                        <option value="">Pilih departemen</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) old('department_id') === (string) $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>

                    <x-input-error
                        :messages="$errors->get('department_id')"
                        class="mt-2"
                    />
                    @if ($departments->isEmpty())
                        <p class="mt-2 text-sm text-amber-700">
                            Belum ada departemen.
                            <a href="{{ route('admin.departments.index') }}" class="font-semibold underline">Tambah departemen</a>
                            sebelum membuat akun.
                        </p>
                    @endif
                </div>

                <div>
                    <x-input-label
                        for="phone"
                        value="Nomor Telepon"
                    />

                    <x-text-input
                        id="phone"
                        name="phone"
                        type="text"
                        class="mt-2 block w-full"
                        :value="old('phone')"
                        placeholder="Contoh: 081234567890"
                    />

                    <x-input-error
                        :messages="$errors->get('phone')"
                        class="mt-2"
                    />
                </div>

                <div>
                    <x-input-label
                        for="joined_at"
                        value="Tanggal Bergabung"
                    />

                    <x-text-input
                        id="joined_at"
                        name="joined_at"
                        type="date"
                        class="mt-2 block w-full"
                        :value="old('joined_at')"
                    />

                    <x-input-error
                        :messages="$errors->get('joined_at')"
                        class="mt-2"
                    />
                </div>

                <div>
                    <x-input-label
                        for="skills"
                        value="Keahlian"
                    />

                    <x-text-input
                        id="skills"
                        name="skills"
                        type="text"
                        class="mt-2 block w-full"
                        :value="old('skills')"
                        placeholder="Contoh: Laravel, UI/UX"
                    />

                    <x-input-error
                        :messages="$errors->get('skills')"
                        class="mt-2"
                    />
                </div>

            </div>

            <div
                class="rounded-xl border border-blue-200
                       bg-blue-50 px-4 py-3"
            >
                <p class="text-sm font-semibold text-blue-700">
                    Kata sandi dibuat otomatis
                </p>

                <p class="mt-1 text-sm text-blue-600">
                    Setelah akun dibuat, Nama pengguna dan Kata sandi
                    sementara akan ditampilkan agar dapat
                    diberikan kepada pengguna.
                </p>
            </div>

            <div
                class="flex justify-end gap-3
                       border-t border-slate-200 pt-6"
            >
                <a
                    href="{{ route('admin.users.index') }}"
                    class="rounded-xl border border-slate-300
                           px-5 py-2.5 text-sm font-semibold
                           text-slate-600 transition
                           hover:bg-slate-50"
                >
                    Batal
                </a>

                <button
                    type="submit"
                    class="rounded-xl bg-red-600 px-5 py-2.5
                           text-sm font-semibold text-white
                           transition hover:bg-red-700"
                >
                    Buat Akun
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
