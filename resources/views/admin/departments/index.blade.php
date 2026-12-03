@extends('layouts.admin')

@section('title', 'Kelola Departemen')
@section('header', 'Kelola Departemen')

@section('content')
    @if (session('success'))
        <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <div class="mb-8">
        <p class="text-sm font-semibold text-red-600">Administrator</p>
        <h2 class="mt-1 text-2xl font-bold text-slate-900">Kelola Departemen</h2>
        <p class="mt-2 text-sm text-slate-500">Departemen di sini menjadi pilihan saat membuat akun dan menentukan anggota proyek.</p>
    </div>

    <section class="mb-6 rounded-2xl border border-slate-200 bg-[#fffdfa] p-6 shadow-sm">
        <h3 class="text-base font-bold text-slate-900">Tambah Departemen</h3>
        <form method="POST" action="{{ route('admin.departments.store') }}" class="mt-4 flex flex-col gap-3 sm:flex-row">
            @csrf
            <div class="flex-1">
                <label for="department-name" class="sr-only">Nama departemen</label>
                <input
                    id="department-name"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    maxlength="255"
                    placeholder="Contoh: IT"
                    class="w-full rounded-xl border-slate-300 bg-white text-sm shadow-sm focus:border-red-500 focus:ring-red-500"
                >
                @error('name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700">
                Tambah Departemen
            </button>
        </form>
    </section>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-[#fffdfa] shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200">
                <thead class="bg-slate-50/70">
                    <tr>
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-400">Nama Departemen</th>
                        <th class="px-6 py-4 text-left text-xs font-semibold uppercase tracking-wider text-slate-400">Pengguna</th>
                        <th class="px-6 py-4 text-right text-xs font-semibold uppercase tracking-wider text-slate-400">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($departments as $department)
                        <tr>
                            <td class="px-6 py-4">
                                <form id="update-department-{{ $department->id }}" method="POST" action="{{ route('admin.departments.update', $department) }}" class="flex flex-col gap-2 sm:flex-row">
                                    @csrf
                                    @method('PATCH')
                                    <label for="department-{{ $department->id }}" class="sr-only">Nama departemen</label>
                                    <input
                                        id="department-{{ $department->id }}"
                                        type="text"
                                        name="name"
                                        value="{{ $department->name }}"
                                        required
                                        maxlength="255"
                                        class="w-full rounded-lg border-slate-300 bg-white text-sm shadow-sm focus:border-red-500 focus:ring-red-500 sm:max-w-sm"
                                    >
                                </form>
                            </td>
                            <td class="px-6 py-4 text-sm text-slate-600">{{ $department->users_count }}</td>
                            <td class="px-6 py-4">
                                <div class="flex justify-end gap-3">
                                    <button type="submit" form="update-department-{{ $department->id }}" class="text-sm font-semibold text-red-600 transition hover:text-red-700">
                                        Simpan
                                    </button>
                                    <form method="POST" action="{{ route('admin.departments.destroy', $department) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            @disabled($department->users_count > 0)
                                            class="text-sm font-semibold text-slate-500 transition hover:text-red-600 disabled:cursor-not-allowed disabled:opacity-40"
                                            title="{{ $department->users_count > 0 ? 'Departemen masih digunakan oleh pengguna' : 'Hapus departemen' }}"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                                @error('name')
                                    <p class="mt-2 text-right text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-6 py-12 text-center text-sm text-slate-500">
                                Belum ada departemen. Tambahkan departemen agar dapat dipilih saat membuat akun.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
