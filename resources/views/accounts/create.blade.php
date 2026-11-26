@extends('layouts.app')

@section('title', 'Daftarkan Akun Baru')

@section('content')
<div class="max-w-xl mx-auto">
    <div class="mb-5">
        <a href="{{ route('accounts.index') }}" class="text-sm text-indigo-600 hover:underline">&larr; Kembali ke Daftar Akun</a>
        <h1 class="text-2xl font-bold text-slate-900 mt-2">Daftarkan Akun Baru ke Database Lokal</h1>
        <p class="text-sm text-slate-500 mt-1">Masukkan <code>#TAG</code> lalu klik <strong>Cek API CoC</strong> untuk mengisi nama akun secara otomatis, atau ketik manual.</p>
    </div>

    <div id="apiFetchAlert" class="hidden mb-4 rounded-xl px-4 py-3 text-sm font-medium"></div>

    <form method="POST" action="{{ route('accounts.store') }}" class="bg-white rounded-xl border border-slate-200 p-6 shadow-sm space-y-4">
        @csrf

        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Tag Akun Clash of Clans <span class="text-rose-600">*</span></label>
            <div class="flex gap-2">
                <input type="text" id="inputTag" name="tag" value="{{ old('tag', $prefillTag) }}" required placeholder="#90J8RQPY2"
                       class="flex-1 rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <button type="button" id="btnFetchPlayerApi" onclick="fetchPlayerFromApi()"
                        class="bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold px-3.5 py-2 rounded-lg shrink-0">
                    Cek API CoC
                </button>
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Pemilik / Nickname Akun <span class="text-rose-600">*</span></label>
            <input type="text" id="inputName" name="name" value="{{ old('name') }}" required placeholder="Contoh: Dark Rahma"
                   class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Clan (Opsional)</label>
                <input type="text" id="inputClanName" name="clan_name" value="{{ old('clan_name') }}"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Tag Clan (Opsional)</label>
                <input type="text" id="inputClanTag" name="clan_tag" value="{{ old('clan_tag') }}"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
        </div>

        <input type="hidden" id="inputThLevel" name="town_hall_level" value="{{ old('town_hall_level') }}">
        <input type="hidden" id="inputBhLevel" name="builder_hall_level" value="{{ old('builder_hall_level') }}">

        <div>
            <label class="block text-sm font-semibold text-slate-700 mb-1">Keterangan Akun</label>
            <textarea name="description" rows="3" placeholder="Catatan tambahan (misal: Akun utama war, TH17 semi-max, dll.)"
                      class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('description') }}</textarea>
        </div>

        <div class="pt-2 flex justify-end gap-2">
            <a href="{{ route('accounts.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-5 py-2 rounded-lg">Simpan Akun</button>
        </div>
    </form>
</div>

<script>
async function fetchPlayerFromApi() {
    const tagInput = document.getElementById('inputTag');
    const btn = document.getElementById('btnFetchPlayerApi');
    const alertBox = document.getElementById('apiFetchAlert');
    const rawTag = tagInput.value.trim();

    if (!rawTag) {
        alertBox.className = 'mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm font-medium';
        alertBox.textContent = 'Masukkan #TAG akun terlebih dahulu.';
        return;
    }

    btn.disabled = true;
    btn.textContent = 'Memeriksa...';

    try {
        const res = await fetch('{{ route("accounts.fetch-player-api") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ tag: rawTag })
        });
        const data = await res.json();

        if (!res.ok || !data.success) {
            alertBox.className = 'mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm font-medium';
            alertBox.textContent = data.message || 'Gagal mengambil data pemain dari API.';
        } else {
            document.getElementById('inputTag').value = data.tag || rawTag;
            document.getElementById('inputName').value = data.name || '';
            document.getElementById('inputClanName').value = data.clan_name || '';
            document.getElementById('inputClanTag').value = data.clan_tag || '';
            document.getElementById('inputThLevel').value = data.town_hall_level || '';
            document.getElementById('inputBhLevel').value = data.builder_hall_level || '';

            alertBox.className = 'mb-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm font-medium';
            alertBox.textContent = 'Ditemukan di API CoC: ' + data.name + ' (TH ' + (data.town_hall_level || '-') + ')';
        }
    } catch (err) {
        alertBox.className = 'mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm font-medium';
        alertBox.textContent = 'Terjadi kesalahan koneksi saat menghubungi server.';
    } finally {
        btn.disabled = false;
        btn.textContent = 'Cek API CoC';
    }
}
</script>
@endsection