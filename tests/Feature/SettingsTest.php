<?php

namespace Tests\Feature;

use App\Models\User;
use App\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_edit(): void
    {
        $this->get('/cms/settings/art')->assertRedirect('/login');
        $this->post('/cms/settings/art0', ['operation' => 'reset'])->assertRedirect('/login');
        $this->actingAs(User::factory()->create());
        foreach (array_keys(SiteSettings::AREAS) as $area) {
            $this->get('/cms/settings/'.$area)->assertOk();
        }
        $this->post('/cms/settings/bad')->assertNotFound();
        $this->assertDatabaseCount('site_settings', 0);
    }

    public function test_artwork_can_be_replaced_and_restored(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $v = app(SiteSettings::class)->get('art1');
        $v['file'] = UploadedFile::fake()->image('image.png');
        $v['label'] = ['Uji avatar', 'Avatar test'];
        $v['target'] = 'now';
        $this->post('/cms/settings/art1', $v)->assertSessionHasNoErrors();
        $id = DB::table('illustrations')->value('id');
        $this->post('/logout');
        $this->get('/en')->assertSee('Avatar test')->assertSee('/illustration/'.$id)->assertSee('/en/now');
        $this->get('/illustration/'.$id)->assertOk();
        $this->actingAs($admin)->post('/cms/settings/art1', ['operation' => 'reset']);
        $this->post('/logout');
        $this->get('/')->assertDontSee('/illustration/'.$id);
        $this->get('/illustration/'.$id)->assertNotFound();
        $this->actingAs($admin)->post('/cms/settings/art1', ['operation' => 'undo']);
        $this->get('/')->assertSee('Uji avatar');
        $v['file'] = UploadedFile::fake()->create('no.php', 12, 'text/plain');
        $this->post('/cms/settings/art1', $v)->assertSessionHasErrors('file');
    }

    public function test_site_content_and_navigation(): void
    {
        $this->actingAs(User::factory()->create());
        $cfg = app(SiteSettings::class);
        $menu = $cfg->get('menu');
        $menu['links'] = [['id' => 'Profil penulis', 'en' => 'My profile', 'url' => 'javascript:alert(1)']];
        $this->post('/cms/settings/menu', $menu)->assertSessionHasErrors('links.0.url');
        $menu['links'][0]['url'] = 'https://example.org';
        $menu['hidden'] = ['now'];
        $this->post('/cms/settings/menu', $menu)->assertRedirect('/cms/settings/menu');
        $identity = $cfg->get('identity');
        $identity['brand'] = ['Nama lokal', 'Local name'];
        $this->post('/cms/settings/identity', $identity)->assertSessionHasNoErrors();
        $this->get('/en')->assertSee('Local name')->assertSee('My profile')->assertDontSee('/en/now');
        $this->get('/')->assertSee('Profil penulis')->assertSee('Nama lokal');
        $this->post('/cms/settings/topics', $cfg->get('topics') + ['new_id' => 'Seni', 'new_en' => 'Art'])->assertSessionHasNoErrors();
        $this->get('/cms/edit')->assertSee('Seni');
        $this->get('/en/writing')->assertSee('Art');
        $d = $cfg->get('sections');
        $d['hidden'] = ['latest', 'research', 'primary'];
        $d['animation'] = 0;
        $this->post('/cms/settings/sections', $d)->assertSessionHasNoErrors();
        $this->get('/')->assertDontSee('Tulisan terbaru')->assertDontSee('Jelajahi tulisan')->assertDontSee('Lihat riset');
    }
}
