<div>
    <label class="text-sm font-semibold text-slate-700">
        Nama proyek
    </label>

    <input
        type="text"
        name="name"
        value="{{ old('name', $project->name ?? '') }}"
        class="mt-2 w-full rounded-xl border-slate-300
               focus:border-red-500 focus:ring-red-500"
        required
    >

    @error('name')
        <p class="mt-1 text-sm text-red-600">
            {{ $message }}
        </p>
    @enderror
</div>

<div>
    <label class="text-sm font-semibold text-slate-700">
        Deskripsi
    </label>

    <textarea
        name="description"
        rows="5"
        class="mt-2 w-full rounded-xl border-slate-300
               focus:border-red-500 focus:ring-red-500"
    >{{ old('description', $project->description ?? '') }}</textarea>

    @error('description')
        <p class="mt-1 text-sm text-red-600">
            {{ $message }}
        </p>
    @enderror
</div>

@php
    $todayDate = today()->format('Y-m-d');
    $projectStartDate = old(
        'start_date',
        isset($project)
            ? $project->start_date?->format('Y-m-d')
            : ''
    );
    $minimumProjectDeadline = max(
        $todayDate,
        $projectStartDate ?: $todayDate
    );
@endphp

<div
    class="grid gap-5 md:grid-cols-2"
    x-data="{ startDate: @js($projectStartDate), today: @js($todayDate) }"
>

    <div>
        <label class="text-sm font-semibold text-slate-700">
            Tanggal Mulai
        </label>

        <input
            type="date"
            name="start_date"
            value="{{ $projectStartDate }}"
            x-model="startDate"
            @if (! isset($project)) min="{{ today()->format('Y-m-d') }}" @endif
            class="mt-2 w-full rounded-xl border-slate-300
                   focus:border-red-500 focus:ring-red-500"
        >

        @error('start_date')
            <p class="mt-1 text-sm text-red-600">
                {{ $message }}
            </p>
        @enderror
    </div>

    <div>
        <label class="text-sm font-semibold text-slate-700">
            Tenggat
        </label>

        <input
            type="date"
            name="deadline"
            value="{{ old(
                'deadline',
                isset($project)
                    ? $project->deadline?->format('Y-m-d')
                    : ''
            ) }}"
            @if (! isset($project) || ! $project->deadline || $project->deadline->format('Y-m-d') >= $todayDate)
                min="{{ $minimumProjectDeadline }}"
                :min="startDate && startDate > today ? startDate : today"
            @endif
            class="mt-2 w-full rounded-xl border-slate-300
                   focus:border-red-500 focus:ring-red-500"
        >

        @error('deadline')
            <p class="mt-1 text-sm text-red-600">
                {{ $message }}
            </p>
        @enderror
    </div>

</div>

<div>
    <label class="text-sm font-semibold text-slate-700">
        Status
    </label>

    <select
        name="status"
        class="mt-2 w-full rounded-xl border-slate-300
               focus:border-red-500 focus:ring-red-500"
    >
        @php
            $projectStatusOptions = match (true) {
                ! isset($project) => [
                    'draft' => 'Draf',
                    'active' => 'Aktif',
                ],
                $project->status === 'completed' => [
                    'completed' => 'Selesai',
                ],
                $project->current_stage_id !== null => [
                    'active' => 'Aktif',
                    'cancelled' => 'Dibatalkan',
                ],
                default => [
                    'draft' => 'Draf',
                    'active' => 'Aktif',
                    'cancelled' => 'Dibatalkan',
                ],
            };
        @endphp

        @foreach ($projectStatusOptions as $value => $label)

            <option
                value="{{ $value }}"
                @selected(
                    old(
                        'status',
                        $project->status ?? 'draft'
                    ) === $value
                )
            >
                {{ $label }}
            </option>

        @endforeach
    </select>

    @error('status')
        <p class="mt-1 text-sm text-red-600">
            {{ $message }}
        </p>
    @enderror
</div>


@if (! isset($project))

    {{-- Alur Kerja --}}
    <div
        data-project-workflow
        class="rounded-2xl border border-slate-200
               bg-slate-50 p-5"
    >

        <div>
            <h3 class="font-semibold text-slate-900">
                Alur kerja proyek
            </h3>

            <p class="mt-1 text-sm text-slate-500">
                Pilih Alur kerja bawaan atau buat tahapan sendiri.
            </p>
        </div>

        <div class="mt-5 grid gap-3 sm:grid-cols-2">

            <label
                class="cursor-pointer rounded-xl border
                       border-slate-200 bg-white p-4"
            >
                <div class="flex items-start gap-3">
                    <input
                        type="radio"
                        name="workflow_type"
                        value="default"
                        @checked(old('workflow_type', 'default') === 'default')
                        class="mt-1 text-red-600
                               focus:ring-red-500"
                    >

                    <div>
                        <p class="font-semibold text-slate-800">
                            Alur kerja bawaan
                        </p>

                        <p class="mt-1 text-xs leading-5 text-slate-500">
                            Perencanaan → Pengembangan →
                            Pengujian → Penerapan
                        </p>
                    </div>
                </div>
            </label>

            <label
                class="cursor-pointer rounded-xl border
                       border-slate-200 bg-white p-4"
            >
                <div class="flex items-start gap-3">
                    <input
                        type="radio"
                        name="workflow_type"
                        value="custom"
                        @checked(old('workflow_type') === 'custom')
                        class="mt-1 text-red-600
                               focus:ring-red-500"
                    >

                    <div>
                        <p class="font-semibold text-slate-800">
                            Alur kerja khusus
                        </p>

                        <p class="mt-1 text-xs leading-5 text-slate-500">
                            Tentukan tahapan Proyek secara manual.
                        </p>
                    </div>
                </div>
            </label>

        </div>

        <div
            data-custom-stages
            @if (old('workflow_type', 'default') !== 'custom') hidden @endif
            class="mt-5"
        >

            @php
                $workflowStages = old('stages', [
                    'Perencanaan',
                    'Pengembangan',
                    'Pengujian',
                    'Penerapan',
                ]);
                $workflowStages = is_array($workflowStages) ? $workflowStages : [];
            @endphp

            <div data-workflow-stages class="space-y-3">
                @foreach ($workflowStages as $index => $stage)
                    <div data-stage-row class="flex items-center gap-3">

                        <div
                            class="flex h-10 w-10 shrink-0
                                   items-center justify-center
                                   rounded-xl bg-white text-sm
                                   font-semibold text-slate-500"
                            data-stage-number
                        >{{ $index + 1 }}</div>

                        <input
                            type="text"
                            name="stages[{{ $index }}]"
                            value="{{ $stage }}"
                            @disabled(old('workflow_type', 'default') !== 'custom')
                            placeholder="Nama tahap"
                            class="w-full rounded-xl border-slate-300
                                   focus:border-red-500
                                   focus:ring-red-500"
                        >

                        <button
                            type="button"
                            data-remove-stage
                            @if (count($workflowStages) <= 1) hidden @endif
                            class="rounded-xl border
                                   border-red-200 px-3 py-2
                                   text-sm font-semibold
                                   text-red-600 hover:bg-red-50"
                        >
                            Hapus
                        </button>

                    </div>
                @endforeach
            </div>

            <button
                type="button"
                data-add-stage
                @disabled(old('workflow_type', 'default') !== 'custom')
                class="mt-4 rounded-xl border
                       border-slate-200 bg-white
                       px-4 py-2 text-sm font-semibold
                       text-slate-600 hover:bg-slate-100"
            >
                + Tambah Tahap
            </button>

        </div>

        @error('workflow_type')
            <p class="mt-3 text-sm text-red-600">
                {{ $message }}
            </p>
        @enderror

        @error('stages')
            <p class="mt-3 text-sm text-red-600">
                {{ $message }}
            </p>
        @enderror

        @error('stages.*')
            <p class="mt-3 text-sm text-red-600">
                {{ $message }}
            </p>
        @enderror

    </div>

@endif
