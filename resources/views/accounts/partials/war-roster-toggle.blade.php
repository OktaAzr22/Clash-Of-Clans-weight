<div data-war-toggle-wrapper="{{ $account->id }}" class="inline-flex items-center gap-1.5 flex-wrap">
    <button type="button"
            data-toggle-war-btn
            data-url="{{ route('accounts.toggle-war-roster', $account->id) }}"
            class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 text-[11px] font-extrabold border transition cursor-pointer
            {{ $account->is_war_roster
                ? 'bg-emerald-50 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 dark:hover:bg-emerald-900/70'
                : 'bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border-slate-200 dark:border-slate-700 hover:bg-slate-200/70 dark:hover:bg-slate-700' }}"
            title="Klik untuk mengganti status Ikut War / Cadangan">
        <span data-war-dot class="h-2 w-2 rounded-full {{ $account->is_war_roster ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
        <span data-war-label>{{ $account->is_war_roster ? 'Ikut War' : 'Cadangan' }}</span>
    </button>

    @if ($account->needs_mineral_update)
        <span data-mineral-alert
              class="inline-flex items-center rounded-md bg-amber-100 dark:bg-amber-950 text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-700 px-2 py-0.5 text-[10px] font-extrabold">
            ⚠ Update Mineral
        </span>
    @endif
</div>