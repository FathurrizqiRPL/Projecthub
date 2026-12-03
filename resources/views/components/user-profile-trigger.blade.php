@props([
    'user',
    'project',
    'canView' => true,
])

@php
    $isProjectMember = $project->relationLoaded('members')
        && $project->members->contains('id', $user?->id);
    $isProjectManager = $user?->role === 'project_manager'
        && (int) $project->created_by === (int) $user->id;
    $canViewProfile = $user !== null
        && ($isProjectMember || $isProjectManager)
        && $canView
        && (
            $project->relationLoaded('members')
                && $project->members->contains('id', auth()->id())
            || (
                auth()->user()->role === 'project_manager'
                && (int) $project->created_by === (int) auth()->id()
            )
        );
@endphp

@if ($canViewProfile)
    <button
        type="button"
        data-user-profile-open
        aria-haspopup="dialog"
        aria-label="Lihat profil {{ $user->name }}"
        data-profile-name="{{ $user->name }}"
        data-profile-username="{{ $user->username }}"
        data-profile-department="{{ $user->department?->name }}"
        data-profile-skills="{{ $user->skills }}"
        data-profile-photo="{{ $user->profile_photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($user->profile_photo) : '' }}"
        {{ $attributes->merge(['class' => 'cursor-pointer text-left underline decoration-dotted underline-offset-2 hover:text-red-700']) }}
    >
        {{ $slot->isEmpty() ? $user->name : $slot }}
    </button>
@else
    <span {{ $attributes->merge(['class' => 'text-left']) }}>
        {{ $slot->isEmpty() ? ($user?->name ?? '-') : $slot }}
    </span>
@endif
