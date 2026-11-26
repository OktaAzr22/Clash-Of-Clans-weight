@extends('layouts.app')

@section('title', 'Rekrutmen')
@section('breadcrumb', 'Rekrutmen')

@section('content')

<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">Rekrutmen</h1>
        <p class="mt-1 text-sm text-slate-500">Kelola undangan dan lamaran anggota baru</p>
    </div>
    <button onclick="openModal('inviteModal')" class="inline-flex items-center gap-2 rounded-xl bg-amber-400 px-4 py-2.5 text-xs font-bold text-ink shadow-lg shadow-amber-500/20 hover:bg-amber-300">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        Undang Anggota
    </button>
</div>

<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-5">
        <div class="flex items-center justify-between">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Slot Terbuka</p>
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-emerald-400/10 text-emerald-400 ring-1 ring-inset ring-emerald-400/20">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
        <p class="mt-3 text-2xl font-bold tracking-tight text-white">49</p>
        <p class="mt-1 text-xs font-medium text-slate-500">dari 50 kapasitas</p>
    </div>

    <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-5">
        <div class="flex items-center justify-between">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Menunggu Review</p>
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-amber-400/10 text-amber-400 ring-1 ring-inset ring-amber-400/20">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </span>
        </div>
        <p class="mt-3 text-2xl font-bold tracking-tight text-white">0</p>
        <p class="mt-1 text-xs font-medium text-slate-500">Belum ada lamaran</p>
    </div>

    <div class="rounded-2xl border border-white/10 bg-white/[0.03] p-5">
        <div class="flex items-center justify-between">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Diterima Bulan Ini</p>
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-violet-400/10 text-violet-400 ring-1 ring-inset ring-violet-400/20">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
            </span>
        </div>
        <p class="mt-3 text-2xl font-bold tracking-tight text-white">0</p>
        <p class="mt-1 text-xs font-medium text-slate-500">—</p>
    </div>
</div>

{{-- Syarat --}}
<div class="rounded-2xl border border-white/10 bg-white/[0.03] p-6">
    <div class="flex items-center justify-between">
        <h2 class="text-sm font-semibold tracking-tight text-white">Syarat Bergabung</h2>
        <button onclick="showToast('Mengedit syarat...', 'info')" class="text-[11px] font-medium text-amber-400 hover:text-amber-300">Edit</button>
    </div>

    <ul class="mt-4 space-y-3">
        <li class="flex items-start gap-3">
            <span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-400/10 text-emerald-400 ring-1 ring-inset ring-emerald-400/20">
                <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </span>
            <div><p class="text-sm font-medium text-white">Town Hall 11+</p><p class="text-[11px] text-slate-500">Bangunan maksimal minimal TH 11</p></div>
        </li>
        <li class="flex items-start gap-3">
            <span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-400/10 text-emerald-400 ring-1 ring-inset ring-emerald-400/20">
                <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </span>
            <div><p class="text-sm font-medium text-white">Piala 3.000+</p><p class="text-[11px] text-slate-500">Minimal tropi untuk ikut perang</p></div>
        </li>
        <li class="flex items-start gap-3">
            <span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-400/10 text-emerald-400 ring-1 ring-inset ring-emerald-400/20">
                <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </span>
            <div><p class="text-sm font-medium text-white">Partisipasi Perang 80%+</p><p class="text-[11px] text-slate-500">Wajib ikut perang secara rutin</p></div>
        </li>
        <li class="flex items-start gap-3">
            <span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-400/10 text-emerald-400 ring-1 ring-inset ring-emerald-400/20">
                <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </span>
            <div><p class="text-sm font-medium text-white">Aktif & Komunikatif</p><p class="text-[11px] text-slate-500">Balas pesan clan dalam 24 jam</p></div>
        </li>
    </ul>
</div>

{{-- Lamaran --}}
<div class="rounded-2xl border border-white/10 bg-white/[0.03]">
    <div class="flex items-center justify-between border-b border-white/5 p-6">
        <div>
            <h2 class="text-sm font-semibold tracking-tight text-white">Lamaran Masuk</h2>
            <p class="mt-1 text-xs text-slate-500">Belum ada lamaran saat ini</p>
        </div>
    </div>

    <div class="px-6 py-16 text-center">
        <div class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-white/5 ring-1 ring-inset ring-white/10">
            <svg class="h-5 w-5 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
        </div>
        <p class="mt-3 text-sm font-medium text-white">Belum ada lamaran</p>
        <p class="mt-1 text-xs text-slate-500">Lamaran akan muncul di sini saat pemain mendaftar</p>
    </div>
</div>

@endsection