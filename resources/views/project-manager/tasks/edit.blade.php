@extends('layouts.project-manager')

@section('title', 'Edit tugas')
@section('header', 'Edit tugas')

@section('content')
<div class="space-y-6">
    <a href="{{ route('project-manager.projects.tasks.show', [$project, $task]) }}"
        class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition hover:text-red-600">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 19l-7-7 7-7"/>
        </svg>
        Kembali ke detail tugas
    </a>

    <div class="rounded-2xl border border-slate-200 bg-[#fffdfa] p-6 shadow-sm lg:p-8">
        <div class="mb-7">
            <p class="text-sm font-semibold text-red-600">{{ $project->name }}</p>
            <h2 class="mt-1 text-2xl font-bold text-slate-900">Edit tugas</h2>
        </div>

        <form method="POST" enctype="multipart/form-data" action="{{ route('project-manager.projects.tasks.update', [$project, $task]) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div>
                <label for="title" class="text-sm font-semibold text-slate-700">Judul tugas</label>
                <input id="title" name="title" type="text" value="{{ old('title', $task->title) }}" required maxlength="255"
                    class="mt-2 block w-full rounded-xl border-slate-300 bg-white text-sm text-slate-700 shadow-sm focus:border-red-500 focus:ring-red-500">
                @error('title')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="text-sm font-semibold text-slate-700">Deskripsi</label>
                <textarea id="description" name="description" rows="5"
                    class="mt-2 block w-full resize-none rounded-xl border-slate-300 bg-white text-sm text-slate-700 shadow-sm focus:border-red-500 focus:ring-red-500">{{ old('description', $task->description) }}</textarea>
                @error('description')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <fieldset>
                <legend class="text-sm font-semibold text-slate-700">Visibilitas untuk semua karyawan</legend>
                <p class="mt-1 text-xs leading-5 text-slate-500">
                    Karyawan yang bukan assignee hanya bisa melihat task, bukan mengerjakannya.
                </p>
                <div class="mt-3 flex flex-wrap gap-4">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="radio" name="visible_to_all_employees" value="1" required
                            @checked(old('visible_to_all_employees', $task->visible_to_all_employees ? '1' : '0') === '1')
                            class="border-slate-300 text-red-600 focus:ring-red-500">
                        Ya, semua karyawan dapat melihat
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="radio" name="visible_to_all_employees" value="0" required
                            @checked(old('visible_to_all_employees', $task->visible_to_all_employees ? '1' : '0') === '0')
                            class="border-slate-300 text-red-600 focus:ring-red-500">
                        Tidak, hanya assignee yang dapat melihat
                    </label>
                </div>
                @error('visible_to_all_employees')
                    <p role="alert" class="mt-2 text-sm font-medium text-red-600">{{ $message }}</p>
                @enderror
            </fieldset>

            <div>
                <label for="attachments" class="text-sm font-semibold text-slate-700">Tambah lampiran tugas</label>
                <div data-file-upload data-max-files="5"
                    class="mt-2 rounded-xl border-2 border-dashed border-slate-200 bg-slate-50 p-4 transition">
                    <div data-file-dropzone>
                        <p class="mb-3 text-xs text-slate-500">Seret dan lepaskan file ke sini, atau pilih file lewat Explorer.</p>
                        <input id="attachments" name="attachments[]" type="file" multiple data-file-input
                            class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-700 shadow-sm file:mr-4 file:border-0 file:bg-red-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-red-700 focus:border-red-500 focus:ring-red-500">
                    </div>
                    <ul data-file-list aria-live="polite" class="mt-2 space-y-1 text-xs text-slate-600"></ul>
                    <p data-file-error role="alert" hidden class="mt-2 text-xs font-medium text-red-600"></p>
                </div>
                <p class="mt-2 text-xs text-slate-400">Opsional. Maksimal 5 file sekali unggah, 10 MB per file. Lampiran lama tetap tersimpan.</p>
                @error('attachments')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('attachments.*')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="project_stage_id" class="text-sm font-semibold text-slate-700">Tahap proyek</label>
                <select id="project_stage_id" name="project_stage_id" required
                    class="mt-2 block w-full rounded-xl border-slate-300 bg-white text-sm text-slate-700 shadow-sm focus:border-red-500 focus:ring-red-500">
                    @foreach ($stages as $stage)
                        <option value="{{ $stage->id }}" @selected(old('project_stage_id', $task->project_stage_id) == $stage->id)>
                            {{ $stage->name }}
                        </option>
                    @endforeach
                </select>
                @error('project_stage_id')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <div>
                    <label class="text-sm font-semibold text-slate-700">Anggota tugas</label>
                    <p class="mt-1 text-xs text-slate-400">Pilih satu atau beberapa anggota yang merupakan anggota proyek.</p>
                </div>

                @if ($project->members->isEmpty())
                    <p class="mt-3 rounded-xl border border-dashed border-slate-200 p-5 text-sm text-slate-500">
                        Belum ada anggota proyek untuk ditugaskan.
                    </p>
                @else
                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                        @foreach ($project->members as $member)
                            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-3 transition hover:border-red-200 hover:bg-red-50/40">
                                <input id="assignee-{{ $member->id }}" type="checkbox" name="assignees[]" value="{{ $member->id }}"
                                    @checked(in_array($member->id, old('assignees', $task->assignees->modelKeys())))
                                    class="h-4 w-4 shrink-0 rounded border-slate-300 text-red-600 focus:ring-red-500">

                                <label for="assignee-{{ $member->id }}" class="flex min-w-0 flex-1 cursor-pointer items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-red-50 text-xs font-bold text-red-600">
                                        {{ strtoupper(substr($member->name, 0, 1)) }}
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold text-slate-700">{{ $member->name }}</span>
                                        <span class="block truncate text-xs text-slate-400">{{ $member->department?->name ?: $member->email }}</span>
                                    </span>
                                </label>

                                <x-user-profile-trigger
                                    :user="$member"
                                    :project="$project"
                                    class="shrink-0 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                >
                                    Detail
                                </x-user-profile-trigger>
                            </div>
                        @endforeach
                    </div>
                @endif

                @error('assignees')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('assignees.*')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="deadline" class="text-sm font-semibold text-slate-700">Tenggat</label>
                <input id="deadline" name="deadline" type="date" value="{{ old('deadline', $task->deadline?->format('Y-m-d')) }}"
                    @if (! $task->deadline || $task->deadline->format('Y-m-d') >= today()->format('Y-m-d'))
                        min="{{ max(today()->format('Y-m-d'), $project->start_date?->format('Y-m-d') ?? '') }}"
                    @endif
                    @if ($project->deadline) max="{{ $project->deadline->format('Y-m-d') }}" @endif
                    class="mt-2 block w-full rounded-xl border-slate-300 bg-white text-sm text-slate-700 shadow-sm focus:border-red-500 focus:ring-red-500">
                <p class="mt-2 text-xs text-slate-400">Tenggat bersifat opsional dan harus berada dalam rentang tanggal proyek.</p>
                @error('deadline')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-6 sm:flex-row sm:justify-end">
                <a href="{{ route('project-manager.projects.tasks.show', [$project, $task]) }}"
                    class="rounded-xl border border-slate-200 px-5 py-2.5 text-center text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit"
                    class="rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700">
                    Simpan perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
