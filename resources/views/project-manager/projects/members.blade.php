@extends('layouts.project-manager')

@section('title', 'Kelola anggota')
@section('header', 'Kelola anggota')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <a href="{{ route('project-manager.projects.show', $project) }}" class="inline-flex items-center gap-2 text-sm font-semibold transition text-slate-500 hover:text-red-600">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 19l-7-7 7-7"/>
        </svg>
        Kembali ke Proyek
    </a>

    <div class="rounded-2xl border border-slate-200 bg-[#fffdfa] p-6 shadow-sm lg:p-8">
        <div>
            <h2 class="text-xl font-bold text-slate-900">Anggota {{ $project->name }}</h2>
            <p class="mt-2 text-sm leading-6 text-slate-500">Pilih karyawan dari departemen {{ auth()->user()->department?->name ?? 'yang sama' }} untuk bergabung dan mengerjakan tugas dalam proyek ini.</p>
        </div>

        <form
            method="POST"
            action="{{ route('project-manager.projects.members.update', $project) }}"
            class="mt-7"
            x-data="{
                search: '',
                employeesMeta: @js($employees->map(fn ($employee): array => [
                    'id' => (string) $employee->id,
                    'text' => mb_strtolower(trim($employee->name.' '.$employee->email.' '.($employee->department?->name ?? ''))),
                ])->values()),
                selectedMemberIds: @js(array_map('strval', (array) old('members', $selectedMembers))),
                initialMemberIds: @js(array_map('strval', $selectedMembers)),
                cancelTaskIds: @js(array_map('strval', (array) old('cancel_tasks', []))),
                tasks: @js($activeTasks),
                matchesSearch(employeeId) {
                    const query = this.search.trim().toLowerCase();
                    if (query === '') {
                        return true;
                    }

                    const employee = this.employeesMeta.find(item => item.id === String(employeeId));

                    return employee ? employee.text.includes(query) : true;
                },
                hasMatchingEmployees() {
                    const query = this.search.trim().toLowerCase();
                    if (query === '') {
                        return this.employeesMeta.length > 0;
                    }

                    return this.employeesMeta.some(item => item.text.includes(query));
                },
                taskNeedsCancellation(task) {
                    const hasRemovedAssignee = task.assigneeIds.some(id =>
                        this.initialMemberIds.includes(String(id))
                        && ! this.selectedMemberIds.includes(String(id))
                    );
                    const hasRemainingAssignee = task.assigneeIds.some(id =>
                        this.selectedMemberIds.includes(String(id))
                    );

                    return hasRemovedAssignee && ! hasRemainingAssignee;
                },
                tasksToCancel() {
                    return this.tasks.filter(task => this.taskNeedsCancellation(task));
                },
            }"
        >
            @csrf
            @method('PUT')

            @if ($employees->isEmpty())
                <div class="p-8 text-center border border-dashed rounded-2xl border-slate-200">
                    <div class="flex items-center justify-center w-12 h-12 mx-auto rounded-2xl bg-slate-100 text-slate-400">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a4 4 0 0 0-4-4h-1M9 20H2v-2a4 4 0 0 1 4-4h3m6 6v-2a6 6 0 0 0-12 0v2m9-10a4 4 0 1 0-8 0 4 4 0 0 0 8 0Zm8 0a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                        </svg>
                    </div>
                    <p class="mt-4 text-sm font-semibold text-slate-700">Belum ada karyawan aktif</p>
                    <p class="mt-1 text-xs leading-5 text-slate-400">Karyawan aktif yang dibuat oleh Administrator akan muncul di sini.</p>
                </div>
            @else
                <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="relative flex-1">
                        <label for="member-search" class="sr-only">Cari karyawan</label>
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m21 21-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z"/>
                        </svg>
                        <input
                            id="member-search"
                            type="search"
                            x-model="search"
                            @keydown.enter.prevent
                            placeholder="Cari nama, email, atau departemen..."
                            class="w-full rounded-xl border-slate-200 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-700 placeholder:text-slate-400 focus:border-red-500 focus:ring-red-500"
                        >
                    </div>

                    <div class="flex items-center gap-3 text-xs text-slate-500">
                        <span><strong class="font-semibold text-slate-700" x-text="selectedMemberIds.length"></strong> dipilih</span>
                        <button
                            type="button"
                            x-cloak
                            x-show="search.trim() !== ''"
                            @click="search = ''"
                            class="rounded-lg border border-slate-200 px-2.5 py-1.5 font-semibold text-slate-600 transition hover:bg-slate-50"
                        >
                            Reset
                        </button>
                    </div>
                </div>

                <div class="space-y-3">
                    @foreach ($employees as $employee)
                        <div
                            x-show="matchesSearch({{ $employee->id }})"
                            class="flex items-center gap-4 p-4 transition border rounded-2xl border-slate-200 hover:border-red-200 hover:bg-red-50/30"
                        >
                            <input
                                id="member-{{ $employee->id }}"
                                type="checkbox"
                                name="members[]"
                                value="{{ $employee->id }}"
                                x-model="selectedMemberIds"
                                @checked(in_array($employee->id, (array) old('members', $selectedMembers)))
                                class="w-4 h-4 text-red-600 rounded border-slate-300 focus:ring-red-500"
                            >

                            <label for="member-{{ $employee->id }}" class="flex min-w-0 flex-1 cursor-pointer items-center gap-4">
                                @if ($employee->profile_photo)
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($employee->profile_photo) }}" alt="" class="h-11 w-11 shrink-0 rounded-full object-cover">
                                @else
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-red-50 text-sm font-bold text-red-600">
                                        {{ strtoupper(substr($employee->name, 0, 1)) }}
                                    </span>
                                @endif

                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-slate-800">{{ $employee->name }}</span>
                                    <span class="mt-0.5 block truncate text-xs text-slate-400">{{ $employee->email }}</span>

                                    @if ($employee->department)
                                        <span class="mt-1 block text-xs text-slate-500">{{ $employee->department->name }}</span>
                                    @endif
                                </span>
                            </label>

                            @if ($project->members->contains('id', $employee->id))
                                <x-user-profile-trigger
                                    :user="$employee"
                                    :project="$project"
                                    class="shrink-0 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                >
                                    Detail
                                </x-user-profile-trigger>
                            @endif

                            <span @class([
                                'inline-flex shrink-0 items-center rounded-full border px-2.5 py-1 text-[10px] font-semibold',
                                'border-emerald-200 bg-emerald-50 text-emerald-700' => $employee->status === 'active',
                                'border-slate-200 bg-slate-100 text-slate-600' => $employee->status !== 'active',
                            ])>
                                {{ $employee->status === 'active' ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>
                    @endforeach
                </div>

                <div
                    x-cloak
                    x-show="! hasMatchingEmployees()"
                    class="mt-3 rounded-2xl border border-dashed border-slate-200 p-6 text-center"
                >
                    <p class="text-sm font-semibold text-slate-700">Karyawan tidak ditemukan</p>
                    <p class="mt-1 text-xs text-slate-400">Coba kata kunci nama, email, atau departemen yang lain.</p>
                </div>
            @endif

            @if ($activeTasks->isNotEmpty())
                <section x-cloak x-show="tasksToCancel().length > 0" class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <h3 class="text-sm font-semibold text-amber-900">Task yang akan kehilangan semua assignee</h3>
                    <p class="mt-1 text-xs leading-5 text-amber-800">
                        Centang task yang memang ingin dibatalkan. Jika task memiliki anggota lain yang tetap dipilih, task akan tetap berjalan dan anggota yang dikeluarkan dilepas dari penugasannya.
                        Task yang dibatalkan tetap menyimpan data dan assignee sebagai catatan; karyawan tidak dapat melanjutkan atau mengubahnya.
                    </p>

                    <div class="mt-3 space-y-2">
                        <template x-for="task in tasksToCancel()" :key="task.id">
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-amber-200 bg-white p-3">
                                <input
                                    type="checkbox"
                                    name="cancel_tasks[]"
                                    x-model="cancelTaskIds"
                                    :value="task.id"
                                    :disabled="! taskNeedsCancellation(task)"
                                    class="mt-0.5 h-4 w-4 rounded border-amber-300 text-red-600 focus:ring-red-500"
                                >
                                <span>
                                    <span class="block text-sm font-semibold text-slate-800" x-text="task.title"></span>
                                    <span class="mt-1 block text-xs text-slate-500">
                                        Assignee saat ini:
                                        <span x-text="task.assigneeNames.join(', ')"></span>
                                    </span>
                                </span>
                            </label>
                        </template>
                    </div>
                </section>
            @endif

            @error('members')
                <p class="mt-4 text-sm text-red-600">{{ $message }}</p>
            @enderror

            @error('members.*')
                <p class="mt-4 text-sm text-red-600">{{ $message }}</p>
            @enderror

            @error('cancel_tasks')
                <p role="alert" class="mt-4 text-sm font-medium text-red-600">{{ $message }}</p>
            @enderror

            @error('cancel_tasks.*')
                <p role="alert" class="mt-4 text-sm font-medium text-red-600">{{ $message }}</p>
            @enderror

            <div class="flex justify-end gap-3 pt-6 mt-8 border-t border-slate-100">
                <a href="{{ route('project-manager.projects.show', $project) }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">
                    Batal
                </a>

                @if ($employees->isNotEmpty())
                    <button type="submit" class="rounded-xl bg-red-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700">
                        Simpan Anggota
                    </button>
                @endif
            </div>
        </form>
    </div>
</div>
@endsection
