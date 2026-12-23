<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\JsonStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CabinetArchiveTest extends TestCase
{
    private JsonStore $data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useIsolatedJsonData();
        config(['data.driver' => 'local', 'uploads.driver' => 'local']);
        $this->data = app(JsonStore::class);
        foreach (['users', 'site_contents', 'publications', 'pembinas', 'pimpinans', 'units', 'anggotas'] as $collection) {
            $this->data->replace($collection, []);
        }
    }

    private function loginAsAdmin(): void
    {
        $this->actingAs((new User)->forceFill(['id' => 1, 'level_akses' => 2]));
    }

    public function test_only_admins_can_manage_the_archive(): void
    {
        $url = route('admin.cabinet.store');
        $this->post($url)->assertRedirect(route('admin.login'));
        $this->actingAs((new User)->forceFill(['id' => 2, 'level_akses' => 1]));
        $this->post($url)->assertForbidden();
        $this->put(route('admin.cabinet.update', '2025'))->assertForbidden();
        $this->delete(route('admin.cabinet.destroy', '2025'))->assertForbidden();
        $this->assertNull($this->data->first('site_contents'));
    }

    public function test_draft_publish_edit_and_delete_keep_the_public_archive_sorted(): void
    {
        $this->loginAsAdmin();
        $form = ['nama' => 'Kabinet Pertama', 'periode' => '2024 / 2025', 'ketua' => 'Ketua terdahulu'];
        $url = route('cabinet.detail', '2024-2025');
        $this->post(route('admin.cabinet.store'), $form)
            ->assertRedirect(route('admin.dashboard', ['tab' => 'arsip']));
        $this->get(route('home'))->assertOk()->assertDontSee('Kabinet Pertama');
        $this->get($url)->assertNotFound();
        $this->get(route('admin.dashboard', ['tab' => 'arsip', 'periode' => '2024-2025']))
            ->assertOk()->assertSee('Kabinet Pertama')->assertSee('Draf');
        $this->put(route('admin.cabinet.update', '2024-2025'), $form + [
            'terbit' => '1', 'deskripsi' => 'Catatan <kabinet>',
            'pengurus' => [['unit' => 'Biro Kominfo', 'anggota' => 'Ari — Staf']],
        ])->assertSessionHasNoErrors();
        $this->post(route('admin.cabinet.store'), ['nama' => 'Kabinet Kedua', 'periode' => '2026', 'terbit' => 1])
            ->assertSessionHasNoErrors();
        $this->get(route('home'))->assertOk()->assertSeeInOrder(['Kabinet Kedua', 'Kabinet Pertama'])->assertSee($url);
        $this->get($url)->assertOk()->assertSee('Catatan <kabinet>')->assertSee('Ketua terdahulu')
            ->assertSee('Biro Kominfo')->assertSee('Ari — Staf');
        $this->put(route('admin.cabinet.update', '2024-2025'), $form + ['terbit' => 0])->assertSessionHasNoErrors();
        $this->get($url)->assertNotFound();
        $this->delete(route('admin.cabinet.destroy', '2024-2025'))->assertSessionHasNoErrors();
        $this->delete(route('admin.cabinet.destroy', '2024-2025'))->assertNotFound();
        $this->assertSame(['2026'], array_column($this->data->first('site_contents')->arsip_kabinet, 'periode'));
    }

    public function test_copying_current_officers_is_editable_and_independent_of_later_changes(): void
    {
        $this->loginAsAdmin();
        $this->data->create('site_contents', ['visi' => 'Visi awal', 'contact_email' => 'hmve@example.com', 'show_join_menu' => true]);
        $leader = $this->data->create('pimpinans', ['posisi' => 'Ketua Himpunan', 'nama' => 'Ketua awal']);
        $this->data->create('pembinas', ['nama' => 'Pembina awal']);
        $unit = $this->data->create('units', ['nama' => 'Kominfo', 'kategori' => 'Biro', 'slug' => 'kominfo']);
        $member = $this->data->create('anggotas', ['unit_id' => $unit->id, 'nama' => 'Eka', 'jabatan' => 'Staf']);

        $form = $this->get(route('admin.dashboard', ['tab' => 'arsip', 'salin' => 1]))
            ->assertOk()->assertSee('Eka — Staf')->assertSee('Pembina awal')->assertSee('Ketua awal')
            ->viewData('cabinetForm');
        $this->assertObjectNotHasProperty('arsip_kabinet', $this->data->first('site_contents'));
        $this->post(route('admin.cabinet.store'), $form + ['periode' => '2025', 'nama' => 'Kabinet Uji', 'terbit' => 1])
            ->assertSessionHasNoErrors();
        $content = $this->data->first('site_contents');
        $this->assertSame('hmve@example.com', $content->contact_email);
        $this->assertTrue($content->show_join_menu);
        $this->data->update('pimpinans', $leader->id, ['nama' => 'Ketua baru']);
        $this->data->delete('anggotas', $member->id);
        $this->put(route('admin.content.update'), ['visi' => 'Visi baru'])->assertSessionHasNoErrors();
        $this->get(route('cabinet.detail', '2025'))->assertOk()->assertSee('Visi awal')->assertSee('Ketua awal')
            ->assertSee('Eka — Staf')->assertDontSee('Ketua baru')->assertDontSee('Visi baru');
    }

    public function test_invalid_periods_duplicates_and_incomplete_groups_are_rejected(): void
    {
        $this->loginAsAdmin();
        $url = route('admin.cabinet.store');
        $form = ['nama' => 'Kabinet Uji', 'periode' => '2025-2026'];
        $this->post($url, $form)->assertSessionHasNoErrors();
        foreach (['2025/2026', '2026-2023', 'bebas'] as $invalid) {
            $this->post($url, ['nama' => 'Duplikat', 'periode' => $invalid])->assertSessionHasErrors('periode');
        }
        $this->put(route('admin.cabinet.update', '2025-2026'), $form + [
            'pengurus' => [['unit' => 'Divisi Riset', 'anggota' => '']],
        ])->assertSessionHasErrors('pengurus.0.anggota');
        $this->put(route('admin.cabinet.update', '2000'), $form)->assertNotFound();
        $this->assertCount(1, $this->data->first('site_contents')->arsip_kabinet);
    }

    public function test_archive_photos_can_be_kept_replaced_and_removed_separately(): void
    {
        $this->loginAsAdmin();
        $form = ['nama' => 'Kabinet Uji', 'periode' => '2025', 'terbit' => 1];
        $update = route('admin.cabinet.update', '2025');
        $paths = [];
        try {
            $this->post(route('admin.cabinet.store'), $form + ['foto' => UploadedFile::fake()->image('foto.jpg')])
                ->assertSessionHasNoErrors();
            $paths[] = $this->data->first('site_contents')->arsip_kabinet[0]['foto'];
            $this->assertStringStartsWith('uploads/kabinet/', $paths[0]);
            $this->put($update, $form)->assertSessionHasNoErrors();
            $this->assertFileExists(public_path($paths[0]));
            $this->get(route('cabinet.detail', '2025'))->assertSee(asset($paths[0]));
            $this->put($update, $form + ['foto' => UploadedFile::fake()->image('foto2.png')])->assertSessionHasNoErrors();
            $paths[] = $this->data->first('site_contents')->arsip_kabinet[0]['foto'];
            $this->assertFileDoesNotExist(public_path($paths[0]));
            $this->assertFileExists(public_path($paths[1]));
            $this->put($update, $form + ['hapus_foto' => 1])->assertSessionHasNoErrors();
            $this->assertFileDoesNotExist(public_path($paths[1]));
        } finally {
            foreach ($paths as $path) {
                if (is_file(public_path($path))) {
                    unlink(public_path($path));
                }
            }
        }
    }

    public function test_vercel_archives_only_accept_cabinet_uploads(): void
    {
        $this->loginAsAdmin();
        config([
            'uploads.driver' => 'vercel',
            'services.vercel_blob.internal_token' => 'test-token',
            'services.vercel_blob.deployment_url' => 'hmve.vercel.app',
        ]);
        Http::fake(['https://hmve.vercel.app/api/blob-delete' => Http::response(null, 204)]);
        $base = 'https://store.public.blob.vercel-storage.com/uploads/';
        $form = ['nama' => 'Kabinet Uji', 'periode' => '2025'];
        $this->post(route('admin.cabinet.store'), $form + ['foto_url' => $base.'hero/photo.jpg'])
            ->assertSessionHasErrors('foto');
        $this->post(route('admin.cabinet.store'), $form + ['foto_url' => $base.'kabinet/photo.jpg'])
            ->assertSessionHasNoErrors();
        $this->delete(route('admin.cabinet.destroy', '2025'))->assertSessionHasNoErrors();
        Http::assertSent(fn ($request) => $request['url'] === $base.'kabinet/photo.jpg');
    }
}
