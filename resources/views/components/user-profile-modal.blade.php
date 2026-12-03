<dialog
    data-user-profile-dialog
    aria-labelledby="user-profile-title"
    class="w-[calc(100%-2rem)] max-w-md rounded-2xl border border-slate-200 bg-[#fffdfa] p-0 text-slate-800 shadow-2xl backdrop:bg-slate-900/50"
>
    <div class="p-6">
        <div class="flex items-start justify-between">
            <div class="flex items-center gap-4">
                <img
                    data-profile-photo
                    alt=""
                    class="hidden h-16 w-16 rounded-full object-cover"
                >
                <span
                    data-profile-avatar
                    class="flex h-16 w-16 items-center justify-center rounded-full bg-red-50 text-xl font-bold text-red-600"
                    aria-hidden="true"
                ></span>

                <div>
                    <h2 id="user-profile-title" data-profile-name class="text-lg font-bold text-slate-900"></h2>
                    <p data-profile-username class="mt-1 text-sm text-slate-500"></p>
                </div>
            </div>

            <form method="dialog">
                <button
                    type="submit"
                    aria-label="Tutup detail profil"
                    class="rounded-lg px-3 py-1 text-xl text-slate-500 hover:bg-slate-100"
                >
                    &times;
                </button>
            </form>
        </div>

        <dl class="mt-6 space-y-4 border-t border-slate-100 pt-5">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Departemen</dt>
                <dd data-profile-department class="mt-1 text-sm text-slate-700"></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Keahlian</dt>
                <dd data-profile-skills class="mt-1 whitespace-pre-line text-sm text-slate-700"></dd>
            </div>
        </dl>
    </div>
</dialog>
