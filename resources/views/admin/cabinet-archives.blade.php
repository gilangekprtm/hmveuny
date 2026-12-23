@php
    $archiveUrl = route('admin.dashboard', ['tab' => 'arsip']);
    $inputClass = 'mt-2 w-full rounded border border-zinc-700 bg-black px-3 py-2 text-white outline-none focus:border-yellow-500';
    $groups = old('pengurus', $cabinetForm['pengurus'] ?? []);
@endphp
<div class="grid min-w-0 items-start gap-6 xl:grid-cols-[1.15fr_1fr]">
    <section id="daftar-arsip" class="min-w-0 rounded-lg border border-zinc-800 bg-zinc-900 xl:order-last">
        <h3 class="border-b border-zinc-800 p-5 text-lg font-bold text-white">Daftar arsip</h3>
        @forelse($cabinets as $cabinet)
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-zinc-800 p-5 last:border-0">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-3 text-xs">
                        <span class="font-semibold text-yellow-500">{{ $cabinet['periode'] }}</span>
                        <span class="{{ $cabinet['terbit'] ? 'text-green-400' : 'text-gray-400' }}">{{ $cabinet['terbit'] ? 'Terbit' : 'Draf' }}</span>
                    </div>
                    <h4 class="mt-1 font-semibold wrap-anywhere text-white">{{ $cabinet['nama'] }}</h4>
                </div>
                <div class="flex flex-wrap gap-4 text-sm">
                    @if($cabinet['terbit'])
                        <a class="hover:underline" href="{{ route('cabinet.detail', $cabinet['periode']) }}">Lihat</a>
                    @endif
                    <a class="text-yellow-400 hover:underline" href="{{ route('admin.dashboard', ['tab' => 'arsip', 'periode' => $cabinet['periode']]) }}#form-arsip">Edit</a>
                    <form method="POST" action="{{ route('admin.cabinet.destroy', $cabinet['periode']) }}" onsubmit="return confirm('Hapus arsip dan foto kabinet periode {{ $cabinet['periode'] }}?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="cursor-pointer text-red-400 hover:underline">Hapus</button>
                    </form>
                </div>
            </div>
        @empty
            <p class="p-5 text-sm text-gray-400">Belum ada periode yang diarsipkan.</p>
        @endforelse
    </section>

    <section id="form-arsip" class="min-w-0 rounded-lg border border-zinc-800 bg-zinc-900 p-5">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-zinc-800 pb-4">
            <h3 class="text-lg font-bold text-yellow-500">{{ $editingCabinet ? 'Edit arsip kabinet' : 'Tambah arsip kabinet' }}</h3>
            @if($editingCabinet || request()->boolean('salin'))
                <a href="{{ $archiveUrl }}" class="text-sm text-gray-300 hover:text-white">Batal</a>
            @else
                <a href="{{ route('admin.dashboard', ['tab' => 'arsip', 'salin' => 1]) }}#form-arsip" class="rounded border border-yellow-500 px-3 py-2 text-sm font-semibold text-yellow-400 hover:bg-yellow-500 hover:text-black">Salin pengurus aktif</a>
            @endif
        </div>
        @if(!$editingCabinet)
            <p class="mb-5 text-sm leading-relaxed text-gray-400">
                {{ request()->boolean('salin') ? 'Periksa salinan pengurus, visi, dan misi di bawah. Lengkapi nama, periode, dan foto kabinet sebelum menyimpan.' : 'Isi periode terdahulu secara manual atau salin pengurus, visi, dan misi saat ini. Perubahan arsip tidak memengaruhi pengurus aktif.' }}
            </p>
        @endif
        <form action="{{ $editingCabinet ? route('admin.cabinet.update', $editingCabinet['periode']) : route('admin.cabinet.store') }}"
              method="POST" enctype="multipart/form-data" data-blob-upload="{{ config('uploads.driver') === 'vercel' ? 'true' : 'false' }}" class="space-y-5 text-sm">
            @csrf
            @if($editingCabinet)
                @method('PUT')
            @endif
            <div class="grid gap-4 sm:grid-cols-[2fr_1fr]">
                <label>Nama kabinet
                    <input name="nama" required maxlength="150" value="{{ old('nama', $cabinetForm['nama'] ?? '') }}" placeholder="Nama lengkap kabinet" class="{{ $inputClass }}">
                </label>
                <label>Periode
                    <input name="periode" required value="{{ old('periode', $cabinetForm['periode'] ?? '') }}" placeholder="2025 atau 2025-2026" class="{{ $inputClass }}">
                </label>
            </div>
            <label class="block">Cerita dan pencapaian kabinet
                <textarea name="deskripsi" rows="4" maxlength="10000" class="{{ $inputClass }}">{{ old('deskripsi', $cabinetForm['deskripsi'] ?? '') }}</textarea>
            </label>
            @if(!empty($cabinetForm['foto']))
                <img src="{{ asset($cabinetForm['foto']) }}" alt="Foto kabinet tersimpan" class="max-h-64 w-full rounded object-contain">
                <label class="flex items-center gap-2"><input type="checkbox" name="hapus_foto" value="1" @checked(old('hapus_foto'))> Hapus foto saat menyimpan</label>
            @endif
            <label class="block">Foto kabinet (opsional)
                <input type="file" name="foto" accept="image/png,image/jpeg,image/webp" data-blob-folder="kabinet" class="mt-2 w-full text-gray-400 file:mr-3 file:rounded file:bg-yellow-500 file:px-3 file:py-2 file:font-semibold file:text-black">
                <span class="mt-2 block text-xs text-gray-400">JPG, PNG, atau WebP hingga 5 MB setelah kompresi. Foto tersimpan terpisah dari foto beranda.</span>
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach(['ketua' => 'Ketua Himpunan', 'wakil' => 'Wakil Ketua Himpunan'] as $key => $label)
                    <label>{{ $label }}
                        <input name="{{ $key }}" maxlength="255" value="{{ old($key, $cabinetForm[$key] ?? '') }}" class="{{ $inputClass }}">
                    </label>
                @endforeach
            </div>
            @foreach(['pembina' => 'Pembina', 'visi' => 'Visi', 'misi' => 'Misi'] as $key => $label)
                <label class="block">{{ $label }}
                    <textarea name="{{ $key }}" rows="{{ $key === 'misi' ? 4 : 2 }}" class="{{ $inputClass }}">{{ old($key, $cabinetForm[$key] ?? '') }}</textarea>
                </label>
            @endforeach

            <fieldset class="min-w-0 space-y-3" data-cabinet-groups>
                <legend class="font-semibold text-yellow-400">Pengurus biro dan divisi</legend>
                <p class="text-gray-400">Tulis satu nama dan jabatan per baris. Kosongkan kedua kolom jika belum ada data.</p>
                @foreach($groups ?: [[]] as $group)
                    <div class="space-y-3 rounded-lg border border-zinc-700 p-3" data-cabinet-group>
                        <label class="block">Biro atau divisi
                            <input name="pengurus[{{ $loop->index }}][unit]" value="{{ $group['unit'] ?? '' }}" maxlength="255" placeholder="Biro Kominfo" class="{{ $inputClass }}">
                        </label>
                        <label class="block">Nama dan jabatan
                            <textarea name="pengurus[{{ $loop->index }}][anggota]" rows="4" maxlength="10000" placeholder="Nama lengkap — Kepala Biro" class="{{ $inputClass }}">{{ $group['anggota'] ?? '' }}</textarea>
                        </label>
                        <button type="button" class="cursor-pointer text-red-400 hover:underline" data-remove-group hidden>Hapus kelompok</button>
                    </div>
                @endforeach
                <button type="button" class="cursor-pointer font-semibold text-yellow-400 hover:underline" data-add-group hidden>+ Tambah biro atau divisi</button>
            </fieldset>

            <input type="hidden" name="terbit" value="0">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="terbit" value="1" @checked(old('terbit', $cabinetForm['terbit'] ?? false)) class="size-4 accent-yellow-500">
                Terbitkan di website
            </label>
            <p class="text-xs text-gray-400">Tanpa centang, arsip disimpan sebagai draf dan hanya terlihat di CMS.</p>
            <button type="submit" class="w-full cursor-pointer rounded bg-yellow-500 py-3 font-bold text-black hover:bg-yellow-400">Simpan arsip</button>
        </form>
    </section>
</div>
