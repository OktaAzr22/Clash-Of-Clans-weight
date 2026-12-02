@extends('layouts.app')

@section('title', 'Edit Akun ' . $account->name)

@section('content')
    <div class="max-w-2xl mx-auto bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <div class="mb-5 pb-4 border-b border-slate-200">
            <h1 class="text-lg font-bold text-slate-900">Edit Profil &amp; Keterangan Akun</h1>
            <p class="text-xs text-slate-500 mt-1">Ubah nama akun, tag, atau catatan keterangan untuk <strong class="font-mono">{{ $account->tag }}</strong>.</p>
        </div>

        <form method="POST" action="{{ route('accounts.update', $account) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Tag Akun Supercell <span class="text-rose-600">*</span></label>
                <input type="text" name="tag" value="{{ old('tag', $account->tag) }}" required
                       class="w-full font-mono uppercase rounded-lg border @error('tag') border-rose-500 @else border-slate-300 @enderror px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('tag')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Akun / Pemilik <span class="text-rose-600">*</span></label>
                <input type="text" name="name" value="{{ old('name', $account->name) }}" required
                       class="w-full rounded-lg border @error('name') border-rose-500 @else border-slate-300 @enderror px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                @error('name')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-semibold text-slate-700 mb-1">Keterangan / Catatan Akun</label>
                <textarea name="description" rows="4"
                          class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('description', $account->description) }}</textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-3">
                <a href="{{ route('accounts.show', $account) }}" class="px-4 py-2 rounded-lg border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
@endsection