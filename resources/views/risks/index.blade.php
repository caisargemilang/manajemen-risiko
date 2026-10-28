@php use App\Models\Risk; @endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">
            Risk Register ITPLN{{ $isAdmin ? ' - Semua Unit' : ' - ' . auth()->user()->name }}
        </h2>
    </x-slot>

    <div class="py-6 max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
        @if (session('ok'))
            <div class="bg-green-100 text-green-800 p-3 rounded print:hidden">{{ session('ok') }}</div>
        @endif
        @if ($errors->any())
            <div class="bg-red-100 text-red-800 p-3 rounded print:hidden">Periksa isian: {{ $errors->first() }}</div>
        @endif

        {{-- FORM ISI RISIKO --}}
        @unless ($isAdmin)
        <form id="form-risiko" method="POST" action="{{ $editingRisk ? route('risks.update', $editingRisk) : route('risks.store') }}" class="bg-white p-5 rounded shadow space-y-4 print:hidden"
              x-data="{li:{{ old('li', $editingRisk->li ?? 3) }},ii:{{ old('ii', $editingRisk->ii ?? 3) }},lr:{{ old('lr', $editingRisk->lr ?? 3) }},ir:{{ old('ir', $editingRisk->ir ?? 3) }},lv(s){return s<=3?'Sangat rendah':s<=6?'Rendah':s<=9?'Moderat':s<=14?'Tinggi':'Ekstrem'}}">
            @csrf
            @if ($editingRisk) @method('PUT') @endif
            <div class="flex items-center justify-between">
                <h3 class="font-bold">{{ $editingRisk ? 'Ubah risiko ' . $editingRisk->code : 'Isi risiko baru' }}</h3>
                @if ($editingRisk)
                    <a href="{{ route('risks.index') }}" class="text-sm text-slate-600 underline">Batal</a>
                @endif
            </div>
            <div class="grid md:grid-cols-3 gap-3">
                <label class="text-sm">Kategori risiko
                    <select name="category" class="w-full rounded border-gray-300">
                        @foreach (Risk::CATEGORIES as $i => $c)
                            <option value="{{ $i }}" @selected(old('category', $editingRisk->category ?? '') == $i)>KR-{{ sprintf('%02d', $i) }} {{ $c[1] }}</option>
                        @endforeach
                    </select></label>
                <label class="text-sm">Pemilik risiko (jabatan)
                    <input name="owner" value="{{ old('owner', $editingRisk->owner ?? '') }}" required class="w-full rounded border-gray-300"></label>
                <label class="text-sm">Sumber risiko
                    <select name="source" class="w-full rounded border-gray-300">
                        <option @selected(old('source', $editingRisk->source ?? 'Internal') === 'Internal')>Internal</option>
                        <option @selected(old('source', $editingRisk->source ?? '') === 'Eksternal')>Eksternal</option></select></label>
            </div>
            <div class="grid md:grid-cols-2 gap-3">
                <label class="text-sm">Tujuan / sasaran
                    <textarea name="objective" required class="w-full rounded border-gray-300">{{ old('objective', $editingRisk->objective ?? '') }}</textarea></label>
                <label class="text-sm">Peristiwa risiko (Risk Event)
                    <textarea name="event" required class="w-full rounded border-gray-300">{{ old('event', $editingRisk->event ?? '') }}</textarea></label>
                <label class="text-sm">Penyebab risiko (Risk Cause)
                    <textarea name="cause" required class="w-full rounded border-gray-300">{{ old('cause', $editingRisk->cause ?? '') }}</textarea></label>
                <label class="text-sm">Pengendalian yang ada (Existing Control)
                    <textarea name="control" class="w-full rounded border-gray-300">{{ old('control', $editingRisk->control ?? '') }}</textarea></label>
            </div>

            <div class="grid md:grid-cols-3 gap-3">
                <fieldset class="border rounded p-3 space-y-2">
                    <legend class="font-bold text-sm px-1">Risiko inherent</legend>
                    <label class="text-sm block">Likelihood
                        <select name="li" x-model.number="li" class="w-full rounded border-gray-300">
                            @foreach (Risk::LIKELIHOOD as $n => $t)<option value="{{ $n }}" @selected(old('li', $editingRisk->li ?? 3) == $n)>{{ $n }} - {{ $t }}</option>@endforeach
                        </select></label>
                    <label class="text-sm block">Impact
                        <select name="ii" x-model.number="ii" class="w-full rounded border-gray-300">
                            @foreach (Risk::IMPACT as $n => $t)<option value="{{ $n }}" @selected(old('ii', $editingRisk->ii ?? 3) == $n)>{{ $n }} - {{ $t }}</option>@endforeach
                        </select></label>
                    <p class="font-semibold text-sm">Skor: <span x-text="li*ii + ' - ' + lv(li*ii)"></span></p>
                </fieldset>
                <fieldset class="border rounded p-3 space-y-2">
                    <legend class="font-bold text-sm px-1">Risiko residual</legend>
                    <label class="text-sm block">Likelihood
                        <select name="lr" x-model.number="lr" class="w-full rounded border-gray-300">
                            @foreach (Risk::LIKELIHOOD as $n => $t)<option value="{{ $n }}" @selected(old('lr', $editingRisk->lr ?? 3) == $n)>{{ $n }} - {{ $t }}</option>@endforeach
                        </select></label>
                    <label class="text-sm block">Impact
                        <select name="ir" x-model.number="ir" class="w-full rounded border-gray-300">
                            @foreach (Risk::IMPACT as $n => $t)<option value="{{ $n }}" @selected(old('ir', $editingRisk->ir ?? 3) == $n)>{{ $n }} - {{ $t }}</option>@endforeach
                        </select></label>
                    <p class="font-semibold text-sm">Skor: <span x-text="lr*ir + ' - ' + lv(lr*ir)"></span></p>
                </fieldset>
                <fieldset class="border rounded p-3 space-y-2">
                    <legend class="font-bold text-sm px-1">Perlakuan risiko</legend>
                    <label class="text-sm block">Opsi
                        <select name="option" class="w-full rounded border-gray-300">
                            @foreach (['Mitigasi', 'Terima', 'Alihkan', 'Hindari'] as $option)
                                <option @selected(old('option', $editingRisk->option ?? 'Mitigasi') === $option)>{{ $option }}</option>
                            @endforeach
                        </select></label>
                    <label class="text-sm block">Tindakan
                        <input name="action" value="{{ old('action', $editingRisk->action ?? '') }}" class="w-full rounded border-gray-300"></label>
                    <label class="text-sm block">PIC
                        <input name="pic" value="{{ old('pic', $editingRisk->pic ?? '') }}" class="w-full rounded border-gray-300"></label>
                    <label class="text-sm block">Target waktu
                        <input type="date" name="due" value="{{ old('due', $editingRisk?->due?->format('Y-m-d')) }}" class="w-full rounded border-gray-300"></label>
                </fieldset>
            </div>
            <button class="bg-sky-800 text-white px-4 py-2 rounded">{{ $editingRisk ? 'Simpan perubahan' : 'Simpan risiko' }}</button>
        </form>
        @endunless

        {{-- DAFTAR RISIKO --}}
        <div class="bg-white p-5 rounded shadow">
            <div class="flex justify-between items-center mb-3">
                <h3 class="font-bold">Daftar risiko</h3>
                <div class="space-x-2 print:hidden">
                    <a href="{{ route('risks.export', request()->query()) }}" class="bg-sky-800 text-white px-3 py-1.5 rounded text-sm">Unduh Excel (CSV)</a>
                    <button type="button" onclick="window.print()" class="border border-sky-800 text-sky-800 px-3 py-1.5 rounded text-sm">Cetak / PDF</button>
                </div>
            </div>
            @if ($isAdmin)
                <form method="GET" action="{{ route('risks.index') }}" class="mb-4 flex flex-wrap items-end gap-3 print:hidden">
                    <label class="text-sm font-medium text-gray-700">Filter unit kerja
                        <select name="unit_id" class="mt-1 rounded border-gray-300 text-sm">
                            <option value="">Semua unit</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}" @selected((string) $selectedUnit === (string) $unit->id)>{{ $unit->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <button class="rounded bg-sky-800 px-3 py-2 text-sm text-white">Terapkan</button>
                    @if ($selectedUnit)
                        <a href="{{ route('risks.index') }}" class="text-sm text-slate-600 underline">Hapus filter</a>
                    @endif
                </form>
            @endif
            <div class="overflow-x-auto">
                <table class="w-full text-sm border-collapse">
                    <thead><tr class="bg-sky-800 text-white text-left">
                        <th class="p-2">Kode</th>
                        @if ($isAdmin)<th class="p-2">Unit kerja</th>@endif
                        <th class="p-2">Risk event</th><th class="p-2">Kategori</th>
                        <th class="p-2">Inherent</th><th class="p-2">Residual</th><th class="p-2">Perlakuan</th>
                        @unless ($isAdmin)<th class="p-2 print:hidden"></th>@endunless
                    </tr></thead>
                    <tbody>
                    @forelse ($risks as $r)
                        @php [$li, $ci] = Risk::level($r->inherent_score); [$lr, $cr] = Risk::level($r->residual_score); @endphp
                        <tr class="border-b align-top">
                            <td class="p-2 whitespace-nowrap">{{ $r->code }}</td>
                            @if ($isAdmin)<td class="p-2 whitespace-nowrap">{{ $r->user->name }}</td>@endif
                            <td class="p-2">{{ $r->event }}</td>
                            <td class="p-2">{{ $r->category_name }}</td>
                            <td class="p-2"><span class="px-2 rounded font-bold text-xs" style="background:{{ $ci }}">{{ $r->inherent_score }} {{ $li }}</span></td>
                            <td class="p-2"><span class="px-2 rounded font-bold text-xs" style="background:{{ $cr }}">{{ $r->residual_score }} {{ $lr }}</span></td>
                            <td class="p-2">{{ $r->option }}{{ $r->action ? ': ' . $r->action : '' }}</td>
                            @unless ($isAdmin)
                            <td class="p-2 print:hidden">
                                <a href="{{ route('risks.edit', $r) }}" class="mr-2 text-sky-800 text-xs underline">Ubah</a>
                                <form method="POST" action="{{ route('risks.destroy', $r) }}" onsubmit="return confirm('Hapus risiko ini?')">
                                    @csrf @method('DELETE')
                                    <button class="text-red-700 text-xs underline">Hapus</button>
                                </form></td>
                            @endunless
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-4 text-center text-gray-500">{{ $isAdmin ? 'Belum ada data risiko untuk filter ini.' : 'Belum ada risiko. Isi form di atas lalu pilih Simpan risiko.' }}</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- PETA RISIKO RESIDUAL --}}
        <div class="bg-white p-5 rounded shadow overflow-x-auto">
            <h3 class="font-bold mb-3">Peta risiko residual</h3>
            <table class="mx-auto border-collapse text-center text-sm">
                <tr><th></th>@foreach (range(1, 5) as $i)<th class="p-1 text-gray-500">I={{ $i }}</th>@endforeach</tr>
                @foreach (range(5, 1) as $l)
                    <tr><th class="p-1 text-gray-500">L={{ $l }}</th>
                    @foreach (range(1, 5) as $i)
                        @php $n = $risks->where('lr', $l)->where('ir', $i)->count(); @endphp
                        <td class="font-bold border-2 border-white" style="width:64px;height:44px;background:{{ Risk::level($l * $i)[1] }}">{{ $n ? $n . ' risiko' : $l * $i }}</td>
                    @endforeach</tr>
                @endforeach
            </table>
        </div>
    </div>
</x-app-layout>
