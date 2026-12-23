<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\JsonStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ContentManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->useIsolatedJsonData();
        foreach (['users', 'pembinas', 'pimpinans', 'units', 'anggotas', 'site_contents', 'publications'] as $collection) {
            app(JsonStore::class)->replace($collection, []);
        }
    }

    public function test_admin_can_manage_site_content_and_publications_shown_on_homepage(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->put(route('admin.content.update'), [
                'sejarah' => 'Sejarah singkat HMVE',
                'visi' => 'Menjadi wadah mahasiswa elektro.',
                'misi' => 'Mengembangkan kompetensi anggota.',
                'join_title' => 'Bergabung dengan HMVE',
                'join_description' => 'Pendaftaran anggota baru.',
                'join_label' => 'Daftar',
                'join_url' => 'https://example.com/daftar',
                'contact_email' => 'hmve@example.com',
                'contact_phone' => '081234567890',
                'contact_address' => 'Yogyakarta',
                'instagram_url' => 'https://instagram.com/hmve',
            ])
            ->assertRedirect(route('admin.dashboard', ['tab' => 'konten']));

        $this->post(route('admin.publication.store'), [
            'kategori' => 'Karya & Prestasi',
            'judul' => 'Prototipe Monitoring Energi',
            'deskripsi' => 'Karya anggota HMVE.',
            'tanggal' => '2026-10-04',
        ])
            ->assertRedirect(route('admin.dashboard', ['tab' => 'publikasi']));

        $publication = app(JsonStore::class)->all('publications')->first();

        $siteContent = app(JsonStore::class)->first('site_contents');
        $this->assertSame('Sejarah singkat HMVE', $siteContent->sejarah);
        $this->assertSame('hmve@example.com', $siteContent->contact_email);
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Sejarah singkat HMVE')
            ->assertSee('Prototipe Monitoring Energi')
            ->assertSee(route('publication.detail', $publication->id))
            ->assertSee('hmve@example.com');

        $this->get(route('publication.detail', $publication->id))
            ->assertOk()
            ->assertSee('Karya anggota HMVE.')
            ->assertDontSee('data-photo-gallery', false);

        $this->put(route('admin.publication.update', $publication->id), [
            'kategori' => 'Berita',
            'judul' => 'Pembaruan HMVE',
            'deskripsi' => 'Informasi terbaru.',
            'tanggal' => '2026-10-04',
        ])->assertRedirect(route('admin.dashboard', ['tab' => 'publikasi']));

        $updatedPublication = app(JsonStore::class)->find('publications', $publication->id);
        $this->assertSame('Pembaruan HMVE', $updatedPublication->judul);

        $this->delete(route('admin.publication.destroy', $publication->id))
            ->assertRedirect(route('admin.dashboard', ['tab' => 'publikasi']));

        $this->assertNull(app(JsonStore::class)->find('publications', $publication->id));
        $this->get(route('publication.detail', $publication->id))->assertNotFound();
    }

    public function test_admin_can_publish_edit_and_remove_individual_documentation_photos(): void
    {
        $this->actingAs($this->createAdmin());
        $fields = ['kategori' => 'Program Kerja', 'judul' => 'CIRCUIT 2026', 'deskripsi' => 'Pengenalan kampus'];
        $data = app(JsonStore::class);
        $paths = [];

        try {
            $this->post(route('admin.publication.store'), $fields + [
                'detail' => "Hari pertama\nSesi <praktik>",
                'foto' => UploadedFile::fake()->image('sampul.jpg'),
                'dokumentasi' => [UploadedFile::fake()->image('satu.png'), UploadedFile::fake()->image('dua.jpg')],
            ])->assertRedirect(route('admin.dashboard', ['tab' => 'publikasi']));

            $publication = $data->first('publications');
            $paths = [$publication->image_url, ...$publication->dokumentasi];
            $this->assertCount(2, $publication->dokumentasi);
            foreach ($paths as $path) {
                $this->assertFileExists(public_path($path));
            }
            [$first, $second] = $publication->dokumentasi;
            $this->get(route('admin.dashboard', ['tab' => 'publikasi', 'edit' => $publication->id]))
                ->assertOk()->assertSee('Hari pertama')->assertSee('name="dokumentasi[]"', false)
                ->assertSee('name="hapus_dokumentasi[]"', false)->assertSee($first);
            $this->get(route('home'))->assertDontSee('Hari pertama');
            $this->get(route('publication.detail', $publication->id))
                ->assertOk()->assertSee('Sesi <praktik>')->assertSee($first)->assertSee($second);

            $this->put(route('admin.publication.update', $publication->id), $fields + [
                'detail' => 'Isi terbaru',
                'hapus_dokumentasi' => [$first],
                'dokumentasi' => [UploadedFile::fake()->image('tiga.jpg')],
            ])->assertSessionHasNoErrors();

            $updated = $data->find('publications', $publication->id);
            $paths = [...$paths, ...$updated->dokumentasi];
            $this->assertSame($publication->image_url, $updated->image_url);
            $this->assertCount(2, $updated->dokumentasi);
            $this->assertSame($second, $updated->dokumentasi[0]);
            $this->assertFileDoesNotExist(public_path($first));
            $this->assertFileExists(public_path($second));
            $this->get(route('publication.detail', $publication->id))->assertOk()
                ->assertSee('Isi terbaru')->assertDontSee($first)->assertSee($updated->dokumentasi[1]);

            $this->delete(route('admin.publication.destroy', $publication->id))->assertSessionHasNoErrors();
            foreach ($updated->dokumentasi as $path) {
                $this->assertFileDoesNotExist(public_path($path));
            }
        } finally {
            foreach ($paths as $path) {
                if (is_file(public_path($path))) {
                    unlink(public_path($path));
                }
            }
        }
    }

    public function test_invalid_photos_or_removal_of_an_unrelated_photo_do_not_modify_the_publication(): void
    {
        $this->actingAs($this->createAdmin());
        $fields = ['kategori' => 'Berita', 'judul' => 'Berita HMVE', 'deskripsi' => 'Kegiatan anggota'];
        $photos = array_map(fn (int $id) => "uploads/dokumentasi/$id.jpg", range(1, 10));
        $data = app(JsonStore::class);
        $record = $data->create('publications', $fields + ['dokumentasi' => $photos]);
        $url = route('admin.publication.update', $record->id);

        $this->put($url, $fields + ['dokumentasi' => [UploadedFile::fake()->create('file.pdf')]])
            ->assertSessionHasErrors('dokumentasi.0');
        $this->put($url, $fields + ['hapus_dokumentasi' => ['uploads/dokumentasi/other.jpg']])
            ->assertSessionHasErrors('hapus_dokumentasi.0');
        $this->put($url, $fields + ['dokumentasi' => [UploadedFile::fake()->image('extra.png')]])
            ->assertSessionHasErrors('dokumentasi');
        $this->assertSame($photos, $data->find('publications', $record->id)->dokumentasi);
    }

    public function test_vercel_documentation_uses_separate_validated_urls_and_keeps_the_cover(): void
    {
        config([
            'uploads.driver' => 'vercel',
            'services.vercel_blob.internal_token' => 'test-token',
            'services.vercel_blob.deployment_url' => 'hmve.vercel.app',
        ]);
        Http::fake(['https://hmve.vercel.app/api/blob-delete' => Http::response(null, 204)]);
        $this->actingAs($this->createAdmin());
        $fields = ['kategori' => 'Kegiatan', 'judul' => 'Seminar', 'deskripsi' => 'Seminar HMVE'];
        $base = 'https://store.public.blob.vercel-storage.com/uploads/';
        $photos = [$base.'dokumentasi/a.jpg', $base.'dokumentasi/b.jpg'];
        $cover = $base.'publikasi/sampul.jpg';
        $this->post(route('admin.publication.store'), $fields + ['dokumentasi_url' => [$cover]])
            ->assertSessionHasErrors('dokumentasi_url.0');
        $this->post(route('admin.publication.store'), $fields + ['foto_url' => $cover, 'dokumentasi_url' => $photos])
            ->assertSessionHasNoErrors();

        $data = app(JsonStore::class);
        $record = $data->first('publications');
        $this->assertSame($photos, $record->dokumentasi);
        $this->put(route('admin.publication.update', $record->id), $fields + ['hapus_dokumentasi' => [$photos[0]]])
            ->assertSessionHasNoErrors();
        $updated = $data->find('publications', $record->id);
        $this->assertSame([$photos[1]], $updated->dokumentasi);
        $this->assertSame($cover, $updated->image_url);
        Http::assertSent(fn ($request) => $request['url'] === $photos[0]);
    }

    public function test_admin_can_toggle_join_menu_visibility(): void
    {
        $admin = $this->createAdmin();

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Bergabung dengan HMVE');

        $this->actingAs($admin)
            ->put(route('admin.content.update'), ['show_join_menu' => '1'])
            ->assertRedirect(route('admin.dashboard', ['tab' => 'konten']));

        $this->assertTrue((bool) app(JsonStore::class)->first('site_contents')->show_join_menu);
        $this->get(route('home'))
            ->assertSee('Bergabung dengan HMVE')
            ->assertSee(route('join'));

        $this->put(route('admin.content.update'), [])
            ->assertRedirect(route('admin.dashboard', ['tab' => 'konten']));

        $this->assertFalse((bool) app(JsonStore::class)->first('site_contents')->show_join_menu);
        $this->get(route('home'))->assertDontSee('Bergabung dengan HMVE');
    }

    public function test_admin_can_save_and_display_programs_of_study_for_leaders_and_members(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        $unit = app(JsonStore::class)->create('units', [
            'nama' => 'Divisi Pengujian',
            'slug' => 'divisi-pengujian',
            'kategori' => 'Divisi',
            'deskripsi' => 'Unit untuk pengujian.',
        ]);

        $this->get(route('admin.dashboard', ['tab' => 'pimpinan']))
            ->assertOk()
            ->assertSee('Program Studi (Opsional)');
        $this->get(route('admin.dashboard', ['tab' => 'anggota']))
            ->assertOk()
            ->assertSee('Program Studi (Opsional)');

        $this->post(route('admin.pimpinan.store'), [
            'nama' => 'Ketua Pengujian',
            'posisi' => 'Ketua Himpunan',
            'prodi' => 'Teknik Elektro',
        ])->assertRedirect(route('admin.dashboard', ['tab' => 'pimpinan']));

        $this->post(route('admin.anggota.store'), [
            'unit_id' => $unit->id,
            'nama' => 'Kepala Pengujian',
            'jabatan' => 'Kepala Divisi',
            'prodi' => 'Teknik Elektronika',
        ])->assertRedirect(route('admin.dashboard', ['tab' => 'anggota']));

        $this->post(route('admin.anggota.store'), [
            'unit_id' => $unit->id,
            'nama' => 'Staf Pengujian',
            'jabatan' => 'Staff',
            'prodi' => 'Teknik Informatika',
        ])->assertRedirect(route('admin.dashboard', ['tab' => 'anggota']));

        $president = app(JsonStore::class)->first('pimpinans');
        $members = app(JsonStore::class)->all('anggotas');
        $this->assertSame('Teknik Elektro', $president->prodi);
        $this->assertSame('Teknik Elektronika', $members->first()->prodi);
        $this->assertSame('Teknik Informatika', $members->last()->prodi);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Teknik Elektro')
            ->assertSee('Teknik Elektronika');

        $this->get(route('unit.detail', $unit->slug))
            ->assertOk()
            ->assertSee('Teknik Elektronika')
            ->assertSee('Teknik Informatika');
    }

    public function test_admin_can_edit_president_and_unit_leader_and_staff_records(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        $unit = app(JsonStore::class)->create('units', [
            'nama' => 'Biro Pengujian',
            'slug' => 'biro-pengujian',
            'kategori' => 'Biro',
            'deskripsi' => 'Biro untuk pengujian.',
        ]);
        $otherUnit = app(JsonStore::class)->create('units', [
            'nama' => 'Divisi Pengujian',
            'slug' => 'divisi-pengujian',
            'kategori' => 'Divisi',
            'deskripsi' => 'Divisi untuk pengujian.',
        ]);
        $president = app(JsonStore::class)->create('pimpinans', [
            'nama' => 'Ketua Lama',
            'posisi' => 'Ketua Himpunan',
            'prodi' => 'Prodi Lama',
            'image_url' => 'uploads/pimpinan/current.webp',
        ]);
        $leader = app(JsonStore::class)->create('anggotas', [
            'unit_id' => $unit->id,
            'nama' => 'Kepala Lama',
            'jabatan' => 'Kepala Biro',
            'prodi' => 'Prodi Lama',
            'deskripsi' => 'Deskripsi lama kepala.',
            'image_url' => 'uploads/anggota/leader.webp',
        ]);
        $staff = app(JsonStore::class)->create('anggotas', [
            'unit_id' => $unit->id,
            'nama' => 'Staf Lama',
            'jabatan' => 'Staff',
            'prodi' => 'Prodi Lama',
            'deskripsi' => 'Deskripsi lama staf.',
            'image_url' => 'uploads/anggota/staff.webp',
        ]);

        $this->get(route('admin.dashboard', ['tab' => 'pimpinan', 'edit_pimpinan' => $president->id]))
            ->assertOk()
            ->assertSee('Edit Ketua / Wakil')
            ->assertSee('value="Ketua Lama"', false)
            ->assertSee('value="Prodi Lama"', false)
            ->assertSee(route('admin.pimpinan.update', $president->id));
        $this->get(route('admin.dashboard', ['tab' => 'anggota', 'edit_anggota' => $leader->id]))
            ->assertOk()
            ->assertSee('Edit Anggota Biro / Divisi')
            ->assertSee('value="Kepala Lama"', false)
            ->assertSee(route('admin.anggota.update', $leader->id));
        $this->get(route('admin.dashboard', ['tab' => 'anggota']))
            ->assertSee(route('admin.dashboard', ['tab' => 'anggota', 'edit_anggota' => $staff->id]));

        $this->put(route('admin.pimpinan.update', $president->id), [
            'nama' => 'Ketua Baru',
            'posisi' => 'Wakil Ketua Himpunan',
            'prodi' => 'Teknik Elektro',
        ])->assertRedirect(route('admin.dashboard', ['tab' => 'pimpinan']));

        $this->put(route('admin.anggota.update', $leader->id), [
            'unit_id' => $otherUnit->id,
            'nama' => 'Kepala Baru',
            'jabatan' => 'Kepala Divisi',
            'prodi' => 'Teknik Elektronika',
            'deskripsi' => 'Deskripsi baru kepala.',
        ])->assertRedirect(route('admin.dashboard', ['tab' => 'anggota']));

        $this->put(route('admin.anggota.update', $staff->id), [
            'unit_id' => $unit->id,
            'nama' => 'Staf Baru',
            'jabatan' => 'Staff Administrasi',
            'prodi' => 'Teknik Informatika',
            'deskripsi' => 'Deskripsi baru staf.',
        ])->assertRedirect(route('admin.dashboard', ['tab' => 'anggota']));

        $updatedPresident = app(JsonStore::class)->find('pimpinans', $president->id);
        $this->assertSame('Ketua Baru', $updatedPresident->nama);
        $this->assertSame('Wakil Ketua Himpunan', $updatedPresident->posisi);
        $this->assertSame('Teknik Elektro', $updatedPresident->prodi);
        $this->assertSame('uploads/pimpinan/current.webp', $updatedPresident->image_url);

        $updatedLeader = app(JsonStore::class)->find('anggotas', $leader->id);
        $this->assertSame('Kepala Baru', $updatedLeader->nama);
        $this->assertSame('Kepala Divisi', $updatedLeader->jabatan);
        $this->assertSame((int) $otherUnit->id, $updatedLeader->unit_id);
        $this->assertSame('Teknik Elektronika', $updatedLeader->prodi);
        $this->assertSame('Deskripsi baru kepala.', $updatedLeader->deskripsi);
        $this->assertSame('uploads/anggota/leader.webp', $updatedLeader->image_url);

        $updatedStaff = app(JsonStore::class)->find('anggotas', $staff->id);
        $this->assertSame('Staf Baru', $updatedStaff->nama);
        $this->assertSame('Staff Administrasi', $updatedStaff->jabatan);
        $this->assertSame('Teknik Informatika', $updatedStaff->prodi);
        $this->assertSame('Deskripsi baru staf.', $updatedStaff->deskripsi);
        $this->assertSame('uploads/anggota/staff.webp', $updatedStaff->image_url);

        $this->get(route('unit.detail', $otherUnit->slug))
            ->assertOk()
            ->assertSee('Kepala Baru')
            ->assertSee('Teknik Elektronika');
        $this->get(route('unit.detail', $unit->slug))
            ->assertOk()
            ->assertSee('Staf Baru')
            ->assertSee('Teknik Informatika');
    }

    public function test_admin_cannot_update_missing_pimpinan_or_anggota_records(): void
    {
        $this->actingAs($this->createAdmin());

        $this->put(route('admin.pimpinan.update', 999), [
            'nama' => 'Tidak Ada',
            'posisi' => 'Ketua Himpunan',
        ])->assertNotFound();

        $this->put(route('admin.anggota.update', 999), [
            'unit_id' => 1,
            'nama' => 'Tidak Ada',
            'jabatan' => 'Staff',
        ])->assertNotFound();
    }

    private function createAdmin(): User
    {
        $record = app(JsonStore::class)->create('users', [
            'name' => 'Admin HMVE',
            'email' => 'admin@example.com',
            'password' => Hash::make('test-password'),
            'level_akses' => 2,
            'remember_token' => null,
        ]);
        $admin = new User;
        $admin->forceFill((array) $record);

        return $admin;
    }
}
