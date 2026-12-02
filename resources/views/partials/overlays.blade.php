{{-- Toast --}}
<div id="toastContainer" class="pointer-events-none fixed right-4 top-4 z-[100] flex w-full max-w-xs flex-col gap-2"></div>

{{-- Modal Undang Anggota --}}
<div id="inviteModal" class="fixed inset-0 z-[70] hidden">
    <div class="absolute inset-0 animate-fade-in bg-black/60 backdrop-blur-sm" onclick="closeModal('inviteModal')"></div>
    <div class="relative grid min-h-full place-items-center p-4">
        <div class="w-full max-w-lg animate-scale-in rounded-2xl border border-white/10 bg-panel shadow-2xl">
            <div class="flex items-center justify-between border-b border-white/5 px-6 py-4">
                <div>
                    <h3 class="text-base font-bold text-white">Undang Anggota</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Kirim undangan bergabung ke clan</p>
                </div>
                <button onclick="closeModal('inviteModal')" class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-white/5">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form onsubmit="submitInvite(event)" class="space-y-4 p-6">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-300">Tag Pemain</label>
                    <input required type="text" placeholder="#ABC123XYZ" class="w-full rounded-xl border border-white/10 bg-white/[0.04] px-4 py-2.5 text-sm text-white placeholder:text-slate-600 outline-none focus:border-amber-400/40 focus:ring-2 focus:ring-amber-400/20">
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-300">Peran</label>
                    <select class="w-full rounded-xl border border-white/10 bg-white/[0.04] px-4 py-2.5 text-sm text-white outline-none focus:border-amber-400/40 focus:ring-2 focus:ring-amber-400/20">
                        <option class="bg-panel">Member</option>
                        <option class="bg-panel">Elder</option>
                        <option class="bg-panel">Co-Leader</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-300">Pesan (opsional)</label>
                    <textarea rows="3" placeholder="Halo! Kami mengundangmu..." class="w-full resize-none rounded-xl border border-white/10 bg-white/[0.04] px-4 py-2.5 text-sm text-white placeholder:text-slate-600 outline-none focus:border-amber-400/40 focus:ring-2 focus:ring-amber-400/20"></textarea>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeModal('inviteModal')" class="rounded-xl border border-white/10 px-4 py-2.5 text-sm font-semibold text-slate-300 hover:bg-white/5">Batal</button>
                    <button type="submit" class="rounded-xl bg-amber-400 px-4 py-2.5 text-sm font-bold text-ink shadow-lg shadow-amber-500/20 hover:bg-amber-300">Kirim Undangan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Alert Dialog --}}
<div id="alertDialog" class="fixed inset-0 z-[80] hidden">
    <div class="absolute inset-0 animate-fade-in bg-black/60 backdrop-blur-sm" onclick="closeAlert()"></div>
    <div class="relative grid min-h-full place-items-center p-4">
        <div class="w-full max-w-sm animate-scale-in rounded-2xl border border-white/10 bg-panel p-6 text-center shadow-2xl">
            <div class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-rose-500/10 ring-1 ring-inset ring-rose-500/20">
                <svg class="h-6 w-6 text-rose-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <h3 class="mt-4 text-lg font-bold text-white">Keluarkan anggota?</h3>
            <p class="mt-2 text-sm leading-relaxed text-slate-400">Anggota ini akan dikeluarkan dari clan. Tindakan ini tidak dapat dibatalkan.</p>
            <div class="mt-6 grid grid-cols-2 gap-2">
                <button onclick="closeAlert()" class="rounded-xl bg-white/[0.06] px-4 py-2.5 text-sm font-semibold text-white ring-1 ring-inset ring-white/10 hover:bg-white/10">Batal</button>
                <button onclick="closeAlert(); closeDrawer(); showToast('Anggota dikeluarkan', 'error')" class="rounded-xl bg-rose-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-600">Ya, Keluarkan</button>
            </div>
        </div>
    </div>
</div>

{{-- Member Drawer (data contoh: ArkaPutra) --}}
<div id="memberDrawer" class="fixed inset-0 z-[60] hidden">
    <div class="absolute inset-0 animate-fade-in bg-black/60 backdrop-blur-sm" onclick="closeDrawer()"></div>
    <div id="drawerPanel" class="absolute right-0 top-0 flex h-full w-full max-w-md translate-x-full flex-col border-l border-white/10 bg-panel shadow-2xl transition-transform duration-300">
        <div class="flex items-center justify-between border-b border-white/5 px-6 py-4">
            <h3 class="text-sm font-semibold text-white">Detail Anggota</h3>
            <button onclick="closeDrawer()" class="grid h-8 w-8 place-items-center rounded-lg text-slate-400 hover:bg-white/5">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-6">
            <div class="flex items-center gap-4">
                <div class="grid h-16 w-16 place-items-center rounded-2xl bg-gradient-to-br from-amber-400 to-orange-600 text-lg font-bold text-white ring-1 ring-white/10">AP</div>
                <div class="min-w-0">
                    <p class="truncate text-lg font-bold text-white">ArkaPutra</p>
                    <p class="text-sm text-slate-400">Leader</p>
                    <p class="mt-0.5 text-[11px] text-slate-600">Bergabung 2 tahun lalu</p>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-3">
                <div class="rounded-xl bg-white/[0.04] p-4 ring-1 ring-inset ring-white/5">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Piala</p>
                    <p class="mt-1 text-lg font-bold text-white">5.312</p>
                </div>
                <div class="rounded-xl bg-white/[0.04] p-4 ring-1 ring-inset ring-white/5">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Bintang Perang</p>
                    <p class="mt-1 text-lg font-bold text-white">1.240</p>
                </div>
                <div class="rounded-xl bg-white/[0.04] p-4 ring-1 ring-inset ring-white/5">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Donasi Diberikan</p>
                    <p class="mt-1 text-lg font-bold text-white">12.400</p>
                </div>
                <div class="rounded-xl bg-white/[0.04] p-4 ring-1 ring-inset ring-white/5">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Donasi Diterima</p>
                    <p class="mt-1 text-lg font-bold text-white">8.200</p>
                </div>
            </div>

            <div class="mt-6">
                <div class="mb-2 flex items-center justify-between">
                    <p class="text-xs font-semibold text-white">Kontribusi Donasi</p>
                    <span class="text-[11px] font-semibold text-amber-400">83%</span>
                </div>
                <div class="h-2 w-full overflow-hidden rounded-full bg-white/10">
                    <div class="h-full rounded-full bg-gradient-to-r from-amber-400 to-orange-500" style="width: 83%"></div>
                </div>
            </div>

            <div class="mt-5">
                <div class="mb-2 flex items-center justify-between">
                    <p class="text-xs font-semibold text-white">Serangan Perang</p>
                    <span class="text-[11px] font-semibold text-slate-400">6 / 6 digunakan</span>
                </div>
                <div class="h-2 w-full overflow-hidden rounded-full bg-white/10">
                    <div class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-teal-500" style="width: 100%"></div>
                </div>
            </div>

            <div class="mt-6 divide-y divide-white/5 rounded-xl border border-white/5 bg-white/[0.02]">
                <div class="flex items-center justify-between px-4 py-3">
                    <span class="text-xs text-slate-500">Town Hall</span>
                    <span class="text-xs font-semibold text-white">TH 15</span>
                </div>
                <div class="flex items-center justify-between px-4 py-3">
                    <span class="text-xs text-slate-500">Status Aktivitas</span>
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-400"><span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span> Aktif</span>
                </div>
            </div>
        </div>

        <div class="flex gap-2 border-t border-white/5 p-4">
            <button onclick="closeDrawer(); showToast('Anggota dipromosikan', 'success')" class="flex-1 rounded-xl bg-white/[0.06] px-4 py-2.5 text-xs font-semibold text-white ring-1 ring-inset ring-white/10 hover:bg-white/10">Promosikan</button>
            <button onclick="openAlert()" class="flex-1 rounded-xl bg-rose-500/10 px-4 py-2.5 text-xs font-semibold text-rose-400 ring-1 ring-inset ring-rose-500/20 hover:bg-rose-500/20">Keluarkan</button>
        </div>
    </div>
</div>