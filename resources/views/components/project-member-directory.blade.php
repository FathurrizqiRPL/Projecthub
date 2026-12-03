@props(['project'])

@php
    $canViewDirectory = $project->members->contains('id', auth()->id())
        || (
            auth()->user()->role === 'project_manager'
            && (int) $project->created_by === (int) auth()->id()
        );
@endphp

@if ($canViewDirectory)
<section class="rounded-2xl border border-slate-200 bg-[#fffdfa] p-6 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h3 class="font-semibold text-slate-900">Anggota proyek</h3>
            <p class="mt-1 text-sm text-slate-500">
                {{ $project->members->count() }} karyawan terdaftar pada proyek ini.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                data-project-members-open
                class="rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50"
            >
                Lihat daftar karyawan
            </button>

            {{ $actions ?? '' }}
        </div>
    </div>

    <dialog
        data-project-members-dialog
        aria-labelledby="project-members-title"
        class="w-[calc(100%-2rem)] max-w-2xl rounded-2xl border border-slate-200 bg-[#fffdfa] p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50"
    >
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 p-6">
            <div>
                <h2 id="project-members-title" class="text-lg font-bold text-slate-900">
                    Daftar karyawan proyek
                </h2>
                <p class="mt-1 text-sm text-slate-500">{{ $project->name }}</p>
            </div>

            <form method="dialog">
                <button
                    type="submit"
                    aria-label="Tutup daftar karyawan"
                    class="rounded-lg px-3 py-1 text-xl text-slate-500 hover:bg-slate-100"
                >
                    &times;
                </button>
            </form>
        </div>

        <div class="max-h-[70vh] space-y-3 overflow-y-auto p-6">
            @forelse ($project->members as $member)
                <div class="flex items-center gap-3 rounded-xl border border-slate-100 bg-white p-3">
                    @if ($member->profile_photo)
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($member->profile_photo) }}"
                            alt=""
                            class="h-10 w-10 rounded-full object-cover"
                        >
                    @else
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-red-50 text-sm font-bold text-red-600">
                            {{ strtoupper(substr($member->name, 0, 1)) }}
                        </span>
                    @endif

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-800">{{ $member->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $member->department?->name ?: 'Departemen belum diisi' }}</p>
                    </div>

                    <x-user-profile-trigger
                        :user="$member"
                        :project="$project"
                        class="shrink-0 rounded-lg border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        Detail
                    </x-user-profile-trigger>
                </div>
            @empty
                <p class="rounded-xl border border-dashed border-slate-200 p-6 text-center text-sm text-slate-500">
                    Belum ada karyawan yang terdaftar pada proyek ini.
                </p>
            @endforelse
        </div>
    </dialog>
</section>
@endif
