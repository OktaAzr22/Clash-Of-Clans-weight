@extends('layouts.app')

@section('title', 'Manage Sistem')

@section('content')
<div class="max-w-4xl space-y-6">
    {{-- HEADER HALAMAN --}}
    <div>
        <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.14em] text-indigo-600 dark:text-indigo-400 mb-1">
            <span class="h-1.5 w-1.5 rounded-full bg-indigo-600 dark:bg-indigo-400"></span>
            Pengaturan • Sistem
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white">
            Manage Sistem
        </h1>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
            Atur preferensi tampilan aplikasi dan kelola pembersihan database lokal.
        </p>
    </div>

    {{-- KARTU 1: PENGATURAN DARK MODE --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200/80 dark:border-slate-800 p-6 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3.5">
                <div class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-slate-900 dark:bg-indigo-600 text-amber-400 dark:text-white">
                    <svg id="themeIconSun" class="hidden w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                    <svg id="themeIconMoon" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                </div>

                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-extrabold text-slate-900 dark:text-white">Mode Gelap (Dark Mode)</h2>
                        <span id="themeStatusBadge"
                              class="rounded-md bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-[11px] font-bold text-slate-600 dark:text-slate-300">
                            Light Mode
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                        Ubah tema antarmuka menjadi gelap agar lebih nyaman digunakan pada malam hari. Preferensi disimpan otomatis di browser ini.
                    </p>
                </div>
            </div>

            {{-- Toggle Switch --}}
            <div class="flex items-center gap-3 shrink-0 self-end sm:self-center">
                <span class="text-xs font-bold text-slate-500 dark:text-slate-400" id="themeToggleLabel">Nonaktif</span>
                <button type="button"
                        id="darkModeSwitch"
                        role="switch"
                        aria-checked="false"
                        onclick="SystemTheme.toggle()"
                        class="relative inline-flex h-7 w-13 shrink-0 cursor-pointer rounded-full border-2 border-transparent bg-slate-200 dark:bg-indigo-600 transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    <span class="sr-only">Aktifkan Dark Mode</span>
                    <span id="darkModeKnob"
                          class="pointer-events-none inline-block h-6 w-6 transform rounded-full bg-white shadow-md ring-0 transition duration-200 ease-in-out translate-x-0"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- KARTU 2: ZONA BERBAHAYA - HAPUS SEMUA DATA SISTEM --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-rose-200 dark:border-rose-900/70 overflow-hidden shadow-xs">
        <div class="px-6 py-4 bg-rose-50/80 dark:bg-rose-950/40 border-b border-rose-200/80 dark:border-rose-900/60 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <div class="grid h-8 w-8 place-items-center rounded-lg bg-rose-600 text-white">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h2 class="text-sm sm:text-base font-extrabold text-rose-950 dark:text-rose-200">
                        Hapus Semua Data Sistem
                    </h2>
                    <p class="text-[11px] text-rose-700 dark:text-rose-300/80">
                        Tindakan permanen — data yang sudah dihapus tidak dapat dikembalikan.
                    </p>
                </div>
            </div>
        </div>

        <div class="p-6 space-y-5">
            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                Fitur ini akan mengosongkan seluruh data operasional yang tersimpan di database lokal, meliputi <strong>semua akun terdaftar</strong>, <strong>rincian bangunan JSON</strong>, <strong>direktori clan (utama & tumbal)</strong>, serta <strong>riwayat jadwal rotasi war</strong>.
            </p>

            {{-- Ringkasan Jumlah Data Saat Ini --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 p-3">
                    <div class="text-[11px] font-bold uppercase text-slate-400">Akun</div>
                    <div class="text-xl font-extrabold text-slate-900 dark:text-white mt-0.5">{{ $accountsCount }}</div>
                </div>
                <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 p-3">
                    <div class="text-[11px] font-bold uppercase text-slate-400">Item Bangunan</div>
                    <div class="text-xl font-extrabold text-slate-900 dark:text-white mt-0.5">{{ $itemsCount }}</div>
                </div>
                <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 p-3">
                    <div class="text-[11px] font-bold uppercase text-slate-400">Clan</div>
                    <div class="text-xl font-extrabold text-slate-900 dark:text-white mt-0.5">{{ $clansCount }}</div>
                </div>
                <div class="rounded-xl border border-slate-200/80 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-800/60 p-3">
                    <div class="text-[11px] font-bold uppercase text-slate-400">Jadwal Rotasi</div>
                    <div class="text-xl font-extrabold text-slate-900 dark:text-white mt-0.5">{{ $rotationsCount }}</div>
                </div>
            </div>

            {{-- Form Konfirmasi Penghapusan --}}
            <form method="POST"
                  action="{{ route('system.reset-data') }}"
                  onsubmit="return confirm('Yakin ingin menghapus SEMUA data akun dan clan secara permanen?');"
                  class="pt-4 border-t border-slate-100 dark:border-slate-800 space-y-3">
                @csrf

                <div>
                    <label for="resetConfirmationInput" class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1.5">
                        Ketik <span class="font-mono bg-rose-100 dark:bg-rose-950 text-rose-800 dark:text-rose-300 px-1.5 py-0.5 rounded">HAPUS SEMUA</span> untuk mengaktifkan tombol hapus:
                    </label>
                    <input type="text"
                           id="resetConfirmationInput"
                           name="confirmation"
                           autocomplete="off"
                           placeholder="HAPUS SEMUA"
                           oninput="toggleResetButton(this.value)"
                           class="w-full sm:max-w-xs rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 px-3.5 py-2 text-xs sm:text-sm font-mono font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-rose-500">
                    @error('confirmation')
                        <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <button type="submit"
                            id="resetAllDataBtn"
                            disabled
                            class="inline-flex items-center gap-2 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:bg-slate-300 dark:disabled:bg-slate-800 disabled:text-slate-500 disabled:cursor-not-allowed text-white text-xs sm:text-sm font-bold px-5 py-2.5 shadow-xs transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        <span>Hapus Semua Data Akun & Clan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const SystemTheme = {
    isDark() {
        return document.documentElement.classList.contains('dark');
    },

    apply(dark) {
        document.documentElement.classList.toggle('dark', dark);
        localStorage.setItem('coc_theme', dark ? 'dark' : 'light');
        this.syncUI();
    },

    toggle() {
        const nextState = !this.isDark();
        this.apply(nextState);
        if (window.showToast) {
            showToast(nextState ? 'Dark Mode diaktifkan' : 'Light Mode diaktifkan', 'success');
        }
    },

    syncUI() {
        const dark = this.isDark();
        const btn = document.getElementById('darkModeSwitch');
        const knob = document.getElementById('darkModeKnob');
        const label = document.getElementById('themeToggleLabel');
        const badge = document.getElementById('themeStatusBadge');
        const iconSun = document.getElementById('themeIconSun');
        const iconMoon = document.getElementById('themeIconMoon');

        if (btn) {
            btn.setAttribute('aria-checked', dark ? 'true' : 'false');
            btn.classList.toggle('bg-indigo-600', dark);
            btn.classList.toggle('bg-slate-200', !dark);
        }
        if (knob) {
            knob.classList.toggle('translate-x-6', dark);
            knob.classList.toggle('translate-x-0', !dark);
        }
        if (label) label.textContent = dark ? 'Aktif' : 'Nonaktif';
        if (badge) badge.textContent = dark ? 'Dark Mode' : 'Light Mode';
        if (iconSun) iconSun.classList.toggle('hidden', !dark);
        if (iconMoon) iconMoon.classList.toggle('hidden', dark);
    }
};

function toggleResetButton(value) {
    const btn = document.getElementById('resetAllDataBtn');
    if (btn) {
        btn.disabled = (value.trim() !== 'HAPUS SEMUA');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    SystemTheme.syncUI();
});
</script>
@endpush