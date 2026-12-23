<?php

namespace App\Http\Controllers;

use App\Http\Requests\CabinetArchiveRequest;
use App\Support\JsonStore;
use App\Support\VercelBlobStore;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HmveController extends Controller
{
    private const MAX_DOCUMENTATION_PHOTOS = 10;

    public function __construct(
        private JsonStore $data,
        private VercelBlobStore $blobStore,
    ) {}

    public function index()
    {
        $pembinas = $this->data->all('pembinas');
        $pimpinans = $this->data->all('pimpinans');
        $biros = $this->unitsWithMembers('Biro');
        $divisis = $this->unitsWithMembers('Divisi');
        $unitLeaders = $biros->concat($divisis)->mapWithKeys(function (object $unit) {
            $roles = $this->classifyUnitMembers($unit->anggotas);

            return [$unit->id => $roles['kepala']->concat($roles['wakil'])];
        });
        $siteContent = $this->data->first('site_contents');
        $publications = $this->publications()->take(3);
        $cabinets = $this->publishedCabinets($siteContent);

        return view('frontend.home', compact(
            'pembinas',
            'pimpinans',
            'biros',
            'divisis',
            'unitLeaders',
            'siteContent',
            'publications',
            'cabinets',
        ));
    }

    public function join()
    {
        $siteContent = $this->data->first('site_contents');

        return view('frontend.join', compact('siteContent'));
    }

    public function detailUnit(string $slug)
    {
        $unit = $this->data->all('units')->firstWhere('slug', $slug);
        abort_if($unit === null, 404);
        $members = $this->membersForUnit($unit->id);
        $roles = $this->classifyUnitMembers($members);

        return view('frontend.unit-detail', array_merge(['unit' => $unit], $roles));
    }

    public function detailPublication(int $publication): View
    {
        $publication = $this->publications()->firstWhere('id', $publication);
        abort_if($publication === null, 404);

        return view('frontend.publication-detail', compact('publication'));
    }

    private function publishedCabinets(?object $content): Collection
    {
        return collect($content->arsip_kabinet ?? [])
            ->whereStrict('terbit', true)
            ->sortByDesc('periode', SORT_STRING);
    }

    public function detailCabinet(string $period): View
    {
        $cabinet = $this->publishedCabinets($this->data->first('site_contents'))
            ->firstWhere('periode', '===', $period);
        abort_if($cabinet === null, 404);

        return view('frontend.cabinet-detail', compact('cabinet'));
    }

    private function uploadFoto(Request $request, string $folder): ?string
    {
        if (config('uploads.driver') === 'vercel') {
            if ($request->hasFile('foto')) {
                throw ValidationException::withMessages([
                    'foto' => 'Unggah gambar melalui browser sebelum menyimpan formulir.',
                ]);
            }

            $url = $request->input('foto_url');

            if (! is_string($url) || trim($url) === '') {
                return null;
            }

            $validatedUrl = Validator::make(
                ['foto_url' => $url],
                ['foto_url' => ['required', 'url', 'max:2048']],
            )->validate()['foto_url'];

            if (! $this->blobStore->ownsUrl($validatedUrl, $folder)) {
                throw ValidationException::withMessages([
                    'foto' => 'URL gambar tidak berasal dari penyimpanan gambar HMVE.',
                ]);
            }

            return $validatedUrl;
        }

        if (! $request->hasFile('foto')) {
            return null;
        }

        return $this->storeLocalPhoto($request->file('foto'), $folder);
    }

    private function storeLocalPhoto(UploadedFile $file, string $folder): string
    {
        $filename = time().'_'.uniqid().'.'.$file->extension();
        $destinationPath = public_path('uploads/'.$folder);

        if (! is_dir($destinationPath) && ! mkdir($destinationPath, 0755, true) && ! is_dir($destinationPath)) {
            throw new \RuntimeException("Unable to create upload directory [{$destinationPath}].");
        }

        $file->move($destinationPath, $filename);

        return 'uploads/'.$folder.'/'.$filename;
    }

    private function classifyUnitMembers(Collection $members): array
    {
        $memberRole = fn (object $member) => $this->memberRole($member);

        return [
            'kepala' => $members->filter(fn (object $member) => $memberRole($member) === 'kepala')->values(),
            'wakil' => $members->filter(fn (object $member) => $memberRole($member) === 'wakil')->values(),
            'staff' => $members->filter(fn (object $member) => $memberRole($member) === 'staff')->values(),
        ];
    }

    private function memberRole(object $member): string
    {
        $jabatan = Str::lower($member->jabatan ?? '');

        if (Str::contains($jabatan, 'wakil')) {
            return 'wakil';
        }

        if (Str::contains($jabatan, 'kepala')) {
            return 'kepala';
        }

        return 'staff';
    }

    public function adminDashboard(Request $request)
    {
        $tab = $request->query('tab', 'unit');
        $pembinas = $this->data->all('pembinas');
        $pimpinans = $this->data->all('pimpinans');
        $units = $this->data->all('units');
        $anggotas = $this->data->all('anggotas')->map(function (object $anggota) {
            $anggota->unit = $this->data->find('units', $anggota->unit_id);

            return $anggota;
        });
        $siteContent = $this->data->first('site_contents')
            ?? (object) array_fill_keys([
                'sejarah', 'visi', 'misi', 'join_title', 'join_description', 'join_label', 'join_url',
                'show_join_menu', 'contact_email', 'contact_phone', 'contact_address', 'instagram_url',
                'youtube_url', 'tiktok_url', 'hero_image',
            ], null);
        $editingUnit = $request->query('edit_unit')
            ? $this->data->find('units', $request->query('edit_unit'))
            : null;
        $editingPimpinan = $request->query('edit_pimpinan')
            ? $this->data->find('pimpinans', $request->query('edit_pimpinan'))
            : null;
        $editingAnggota = $request->query('edit_anggota')
            ? $this->data->find('anggotas', $request->query('edit_anggota'))
            : null;
        $publications = $this->publications();
        $maxDocumentationPhotos = self::MAX_DOCUMENTATION_PHOTOS;
        $editingPublication = $request->query('edit')
            ? $this->data->find('publications', $request->query('edit'))
            : null;
        $users = $this->data->all('users')->map(fn (object $user) => (object) [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'level_akses' => (int) $user->level_akses,
        ]);
        $editingUserRecord = $request->query('edit_user')
            ? $this->data->find('users', $request->query('edit_user'))
            : null;
        $editingUser = $editingUserRecord ? (object) [
            'id' => $editingUserRecord->id,
            'name' => $editingUserRecord->name,
            'email' => $editingUserRecord->email,
            'level_akses' => (int) $editingUserRecord->level_akses,
        ] : null;
        $currentUserId = (int) Auth::id();

        $cabinets = collect($siteContent->arsip_kabinet ?? [])->sortByDesc('periode', SORT_STRING);
        $editingCabinet = null;
        $cabinetForm = [];
        if ($tab === 'arsip' && $request->filled('periode')) {
            $editingCabinet = $cabinets->firstWhere('periode', '===', $request->query('periode'));
            abort_if($editingCabinet === null, 404);
            $cabinetForm = $editingCabinet;
        } elseif ($tab === 'arsip' && $request->boolean('salin')) {
            $cabinetForm = [
                'ketua' => $pimpinans->firstWhere('posisi', 'Ketua Himpunan')?->nama,
                'wakil' => $pimpinans->firstWhere('posisi', 'Wakil Ketua Himpunan')?->nama,
                'pembina' => $pembinas->pluck('nama')->implode("\n"),
                'visi' => $siteContent->visi,
                'misi' => $siteContent->misi,
                'pengurus' => $anggotas->groupBy('unit_id')->map(function (Collection $members) {
                    $unit = $members->first()->unit;

                    return [
                        'unit' => $unit ? $unit->kategori.' '.$unit->nama : '',
                        'anggota' => $members->map(fn (object $member) => $member->nama.' — '.$member->jabatan)->implode("\n"),
                    ];
                })->values()->all(),
            ];
        }

        if ($editingPublication?->tanggal) {
            $editingPublication->tanggal = Carbon::parse($editingPublication->tanggal);
        }

        return view('admin.dashboard', compact(
            'pembinas',
            'pimpinans',
            'units',
            'anggotas',
            'tab',
            'siteContent',
            'publications',
            'editingPublication',
            'maxDocumentationPhotos',
            'cabinets',
            'editingCabinet',
            'cabinetForm',
            'editingUnit',
            'editingPimpinan',
            'editingAnggota',
            'users',
            'editingUser',
            'currentUserId',
        ));
    }

    public function updateSiteContent(Request $request)
    {
        $validated = $request->validate([
            'sejarah' => 'nullable|string|max:10000',
            'visi' => 'nullable|string|max:2000',
            'misi' => 'nullable|string|max:5000',
            'join_title' => 'nullable|string|max:255',
            'join_description' => 'nullable|string|max:2000',
            'join_label' => 'nullable|string|max:80',
            'join_url' => 'nullable|url|max:255',
            'show_join_menu' => 'sometimes|boolean',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:40',
            'contact_address' => 'nullable|string|max:1000',
            'instagram_url' => 'nullable|url|max:255',
            'youtube_url' => 'nullable|url|max:255',
            'tiktok_url' => 'nullable|url|max:255',
            'foto' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:10240',
            'remove_hero_image' => 'sometimes|boolean',
        ]);

        $validated['show_join_menu'] = $request->boolean('show_join_menu');
        $removeHeroImage = $request->boolean('remove_hero_image');
        unset($validated['foto'], $validated['remove_hero_image']);
        $siteContent = $this->data->first('site_contents');
        $previousHeroImage = $siteContent?->hero_image;
        $newHeroImage = $this->uploadFoto($request, 'hero');

        if ($newHeroImage !== null) {
            $validated['hero_image'] = $newHeroImage;
        } elseif ($removeHeroImage) {
            $validated['hero_image'] = null;
        }

        if ($siteContent) {
            $this->data->update('site_contents', $siteContent->id, $validated);
        } else {
            $this->data->create('site_contents', $validated);
        }

        if ($newHeroImage !== null || $removeHeroImage) {
            $this->deleteUploadedPhoto($previousHeroImage, 'hero');
        }

        return redirect()->route('admin.dashboard', ['tab' => 'konten'])->with('success', 'Konten website berhasil diperbarui.');
    }

    private function deleteUploadedPhoto(?string $path, string $folder): void
    {
        if ($path && $this->blobStore->ownsUrl($path, $folder)) {
            $this->blobStore->delete($path);

            return;
        }

        if (! $path || ! preg_match('~\Auploads/'.preg_quote($folder, '~').'/[A-Za-z0-9._-]+\z~D', $path)) {
            return;
        }

        $absolutePath = public_path($path);

        if (is_file($absolutePath) && ! unlink($absolutePath)) {
            throw new \RuntimeException("Unable to delete image [{$absolutePath}].");
        }
    }

    public function saveCabinet(CabinetArchiveRequest $request, ?string $period = null): RedirectResponse
    {
        $entry = $request->safe()->except(['foto', 'hapus_foto']);
        $entry['terbit'] = $request->boolean('terbit');
        $entry['pengurus'] ??= [];
        $photo = $this->uploadFoto($request, 'kabinet');
        if ($photo !== null || $request->boolean('hapus_foto')) {
            $entry['foto'] = $photo;
        }

        try {
            $this->changeCabinet($period, $entry);
        } catch (\Throwable $error) {
            if ($photo && config('uploads.driver') === 'local') {
                $this->deleteUploadedPhoto($photo, 'kabinet');
            }
            throw $error;
        }

        return redirect()->route('admin.dashboard', ['tab' => 'arsip'])
            ->with('success', $entry['terbit'] ? 'Arsip kabinet diterbitkan.' : 'Draf arsip kabinet disimpan.');
    }

    public function destroyCabinet(string $period): RedirectResponse
    {
        $this->changeCabinet($period, null);

        return redirect()->route('admin.dashboard', ['tab' => 'arsip'])->with('success', 'Arsip kabinet dihapus.');
    }

    private function changeCabinet(?string $period, ?array $entry): void
    {
        $previousPhoto = null;
        $content = $this->data->updateOrCreateFirst('site_contents', function (?object $content) use ($period, $entry, &$previousPhoto) {
            $archives = collect($content->arsip_kabinet ?? []);
            $existing = $archives->firstWhere('periode', '===', $period);
            abort_if($period !== null && $existing === null, 404);
            $previousPhoto = $existing['foto'] ?? null;
            $remaining = $archives->reject(fn (array $archive) => $archive['periode'] === $period);

            if ($entry !== null) {
                if ($remaining->containsStrict('periode', $entry['periode'])) {
                    throw ValidationException::withMessages(['periode' => 'Periode ini sudah diarsipkan. Pilih Edit untuk memperbaruinya.']);
                }
                $remaining->push(array_replace($existing ?? [], $entry));
            }

            return ['arsip_kabinet' => $remaining->values()->all()];
        });

        if ($previousPhoto && ! in_array($previousPhoto, array_column($content->arsip_kabinet, 'foto'), true)) {
            rescue(fn () => $this->deleteUploadedPhoto($previousPhoto, 'kabinet'));
        }
    }

    public function storePublication(Request $request)
    {
        $this->savePublication($request);

        return redirect()->route('admin.dashboard', ['tab' => 'publikasi'])->with('success', 'Publikasi berhasil ditambahkan.');
    }

    public function updatePublication(Request $request, int $publication)
    {
        $existing = $this->data->find('publications', $publication);
        abort_if($existing === null, 404);

        $this->savePublication($request, $existing);

        return redirect()->route('admin.dashboard', ['tab' => 'publikasi'])->with('success', 'Publikasi berhasil diperbarui.');
    }

    public function destroyPublication(int $publication)
    {
        $existing = $this->data->find('publications', $publication);
        abort_unless($this->data->delete('publications', $publication), 404);
        $this->removeDocumentation($existing->dokumentasi ?? []);

        return redirect()->route('admin.dashboard', ['tab' => 'publikasi'])->with('success', 'Publikasi berhasil dihapus.');
    }

    /** @param  list<string>  $current */
    private function validatePublication(Request $request, array $current): array
    {
        $vercel = config('uploads.driver') === 'vercel';
        $limit = self::MAX_DOCUMENTATION_PHOTOS;

        return $request->validate([
            'kategori' => 'required|in:Berita,Kegiatan,Program Kerja,Karya & Prestasi',
            'judul' => 'required|string|max:255',
            'deskripsi' => 'required|string|max:20000',
            'detail' => 'nullable|string|max:50000',
            'tanggal' => 'nullable|date',
            'foto' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
            'dokumentasi' => [Rule::prohibitedIf($vercel), 'array', 'list', "max:$limit"],
            'dokumentasi.*' => 'required|image|mimes:png,jpg,jpeg,webp|max:5120',
            'dokumentasi_url' => [Rule::prohibitedIf(! $vercel), 'array', 'list', "max:$limit"],
            'dokumentasi_url.*' => [
                'required', 'string', 'distinct', 'max:2048', 'url:https',
                'regex:~\Ahttps://[a-z0-9-]+\.public\.blob\.vercel-storage\.com/uploads/dokumentasi/[A-Za-z0-9._-]+\z~i',
            ],
            'hapus_dokumentasi' => ['array', 'list', "max:$limit"],
            'hapus_dokumentasi.*' => ['required', 'string', 'distinct', Rule::in($current)],
        ], [
            'dokumentasi.max' => "Maksimal $limit foto dokumentasi per publikasi.",
            'dokumentasi_url.max' => "Maksimal $limit foto dokumentasi per publikasi.",
            'dokumentasi.*.image' => 'Setiap dokumentasi harus berupa gambar.',
            'dokumentasi.*.mimes' => 'Gunakan gambar JPG, PNG, atau WebP.',
            'dokumentasi.*.max' => 'Ukuran setiap foto dokumentasi maksimal 5 MB.',
            'dokumentasi_url.*.regex' => 'URL dokumentasi tidak berasal dari penyimpanan HMVE.',
            'hapus_dokumentasi.*.in' => 'Foto yang dipilih tidak ada di publikasi ini.',
        ]);
    }

    private function savePublication(Request $request, ?object $existing = null): void
    {
        $current = $existing->dokumentasi ?? [];
        $validated = $this->validatePublication($request, $current);
        $limit = self::MAX_DOCUMENTATION_PHOTOS;
        $removed = $validated['hapus_dokumentasi'] ?? [];
        $retained = array_diff($current, $removed);
        $files = $validated['dokumentasi'] ?? [];
        $urls = $validated['dokumentasi_url'] ?? [];
        if (count($retained) + count($files) + count($urls) > $limit) {
            throw ValidationException::withMessages(['dokumentasi' => "Maksimal $limit foto dokumentasi per publikasi."]);
        }

        unset($validated['foto'], $validated['dokumentasi'], $validated['dokumentasi_url'], $validated['hapus_dokumentasi']);
        $cover = $this->uploadFoto($request, 'publikasi');
        $validated['image_url'] = $cover ?? $existing?->image_url;
        $stored = [];

        try {
            foreach ($files as $file) {
                $stored[] = $this->storeLocalPhoto($file, 'dokumentasi');
            }
            if ($current || $stored || $urls) {
                $validated['dokumentasi'] = array_values(array_unique([...$retained, ...$stored, ...$urls]));
            }

            if ($existing) {
                $this->data->update('publications', $existing->id, $validated);
            } else {
                $this->data->create('publications', $validated);
            }
        } catch (\Throwable $error) {
            foreach ($stored as $photo) {
                $this->deleteUploadedPhoto($photo, 'dokumentasi');
            }
            if ($cover && config('uploads.driver') !== 'vercel') {
                $this->deleteUploadedPhoto($cover, 'publikasi');
            }
            throw $error;
        }

        $this->removeDocumentation($removed);
    }

    /** @param  list<string>  $photos */
    private function removeDocumentation(array $photos): void
    {
        if (! $photos) {
            return;
        }

        $inUse = $this->data->all('publications')->pluck('dokumentasi')->flatten()->all();
        foreach (array_diff($photos, $inUse) as $photo) {
            rescue(fn () => $this->deleteUploadedPhoto($photo, 'dokumentasi'));
        }
    }

    public function storeUnit(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'kategori' => 'required|in:Biro,Divisi',
            'deskripsi' => 'required|string',
            'foto' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
        ]);

        $slug = Str::slug($validated['nama']);
        $baseSlug = $slug;
        $suffix = 2;

        while ($this->data->firstWhere('units', 'slug', $slug)) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        $unitAttributes = [
            'nama' => $validated['nama'],
            'slug' => $slug,
            'kategori' => $validated['kategori'],
            'deskripsi' => $validated['deskripsi'],
            'foto_bersama' => $this->uploadFoto($request, 'unit'),
        ];

        try {
            $this->data->createUnique('units', 'slug', $slug, $unitAttributes);
        } catch (DomainException) {
            throw ValidationException::withMessages([
                'nama' => 'Nama tersebut sudah digunakan oleh Biro atau Divisi lain.',
            ]);
        }

        return redirect()->route('admin.dashboard', ['tab' => 'unit'])->with('success', 'Biro/Divisi berhasil ditambahkan!');
    }

    public function updateUnit(Request $request, int $unit)
    {
        $existing = $this->data->find('units', $unit);
        abort_if($existing === null, 404);

        $validated = $request->validate([
            'deskripsi' => 'required|string',
            'foto' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
        ]);

        $this->data->update('units', $unit, [
            'deskripsi' => $validated['deskripsi'],
            'foto_bersama' => $this->uploadFoto($request, 'unit') ?? $existing->foto_bersama,
        ]);

        return redirect()->route('admin.dashboard', ['tab' => 'unit'])->with('success', 'Detail Biro/Divisi berhasil diperbarui!');
    }

    public function destroyUnit(int $unit)
    {
        abort_unless($this->data->delete('units', $unit), 404);
        $members = $this->data->all('anggotas')->where('unit_id', $unit);

        foreach ($members as $member) {
            $this->data->delete('anggotas', $member->id);
        }

        return redirect()->route('admin.dashboard', ['tab' => 'unit'])->with('success', 'Data berhasil dihapus!');
    }

    public function storePembina(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'jabatan' => 'required|string|max:255',
            'foto' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
        ]);

        $this->data->create('pembinas', [
            'nama' => $validated['nama'],
            'jabatan' => $validated['jabatan'],
            'image_url' => $this->uploadFoto($request, 'pembina'),
        ]);

        return redirect()->route('admin.dashboard', ['tab' => 'pembina'])->with('success', 'Data Pembina berhasil ditambahkan!');
    }

    public function destroyPembina(int $id)
    {
        abort_unless($this->data->delete('pembinas', $id), 404);

        return redirect()->route('admin.dashboard', ['tab' => 'pembina'])->with('success', 'Data Pembina berhasil dihapus!');
    }

    public function storePimpinan(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'posisi' => 'required|in:Ketua Himpunan,Wakil Ketua Himpunan',
            'prodi' => 'nullable|string|max:255',
            'foto' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
        ]);

        $this->data->create('pimpinans', [
            'nama' => $validated['nama'],
            'posisi' => $validated['posisi'],
            'prodi' => $validated['prodi'] ?? null,
            'image_url' => $this->uploadFoto($request, 'pimpinan'),
        ]);

        return redirect()->route('admin.dashboard', ['tab' => 'pimpinan'])->with('success', 'Data Pimpinan berhasil ditambahkan!');
    }

    public function updatePimpinan(Request $request, int $id)
    {
        $existing = $this->data->find('pimpinans', $id);
        abort_if($existing === null, 404);

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'posisi' => 'required|in:Ketua Himpunan,Wakil Ketua Himpunan',
            'prodi' => 'nullable|string|max:255',
            'foto' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
        ]);

        $this->data->update('pimpinans', $id, [
            'nama' => $validated['nama'],
            'posisi' => $validated['posisi'],
            'prodi' => $validated['prodi'] ?? null,
            'image_url' => $this->uploadFoto($request, 'pimpinan') ?? $existing->image_url,
        ]);

        return redirect()->route('admin.dashboard', ['tab' => 'pimpinan'])->with('success', 'Data Pimpinan berhasil diperbarui!');
    }

    public function destroyPimpinan(int $id)
    {
        abort_unless($this->data->delete('pimpinans', $id), 404);

        return redirect()->route('admin.dashboard', ['tab' => 'pimpinan'])->with('success', 'Data Pimpinan berhasil dihapus!');
    }

    public function storeAnggota(Request $request)
    {
        $validated = $request->validate([
            'unit_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $this->data->find('units', $value)) {
                        $fail('Biro atau divisi yang dipilih tidak ditemukan.');
                    }
                },
            ],
            'nama' => 'required|string|max:255',
            'jabatan' => 'required|string|max:255',
            'prodi' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string',
            'foto' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
        ]);

        $this->data->create('anggotas', [
            'unit_id' => (int) $validated['unit_id'],
            'nama' => $validated['nama'],
            'jabatan' => $validated['jabatan'],
            'prodi' => $validated['prodi'] ?? null,
            'deskripsi' => $validated['deskripsi'] ?? null,
            'image_url' => $this->uploadFoto($request, 'anggota') ?? $request->input('image_url'),
        ]);

        return redirect()->route('admin.dashboard', ['tab' => 'anggota'])->with('success', 'Anggota berhasil ditambahkan!');
    }

    public function updateAnggota(Request $request, int $id)
    {
        $existing = $this->data->find('anggotas', $id);
        abort_if($existing === null, 404);

        $validated = $request->validate([
            'unit_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $this->data->find('units', $value)) {
                        $fail('Biro atau divisi yang dipilih tidak ditemukan.');
                    }
                },
            ],
            'nama' => 'required|string|max:255',
            'jabatan' => 'required|string|max:255',
            'prodi' => 'nullable|string|max:255',
            'deskripsi' => 'nullable|string',
            'foto' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
        ]);

        $this->data->update('anggotas', $id, [
            'unit_id' => (int) $validated['unit_id'],
            'nama' => $validated['nama'],
            'jabatan' => $validated['jabatan'],
            'prodi' => $validated['prodi'] ?? null,
            'deskripsi' => $validated['deskripsi'] ?? null,
            'image_url' => $this->uploadFoto($request, 'anggota') ?? $existing->image_url,
        ]);

        return redirect()->route('admin.dashboard', ['tab' => 'anggota'])->with('success', 'Data anggota berhasil diperbarui!');
    }

    public function destroyAnggota(int $id)
    {
        abort_unless($this->data->delete('anggotas', $id), 404);

        return redirect()->route('admin.dashboard', ['tab' => 'anggota'])->with('success', 'Data anggota berhasil dihapus!');
    }

    private function unitsWithMembers(string $category): Collection
    {
        return $this->data->all('units')
            ->where('kategori', $category)
            ->map(function (object $unit) {
                $unit->anggotas = $this->membersForUnit($unit->id);

                return $unit;
            })
            ->values();
    }

    private function membersForUnit(int|string $unitId): Collection
    {
        return $this->data->all('anggotas')
            ->where('unit_id', (int) $unitId)
            ->values();
    }

    private function publications(): Collection
    {
        return $this->data->all('publications')
            ->sortByDesc(fn (object $publication) => ($publication->tanggal ?? '').' '.($publication->created_at ?? ''))
            ->map(function (object $publication) {
                if ($publication->tanggal ?? null) {
                    $publication->tanggal = Carbon::parse($publication->tanggal);
                }

                return $publication;
            })
            ->values();
    }
}
