<?php

namespace Tests\Feature;

use App\Models\User;
use App\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MusicTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_manage_tracks_and_only_active_file_is_served(): void
    {
        Storage::fake('local');
        $this->get('/cms/settings/music')->assertRedirect('/login');
        $this->post('/cms/settings/music', [])->assertRedirect('/login');
        $this->get('/')->assertDontSee('id="site-track"', false);
        $admin = User::factory()->create();
        $this->actingAs($admin)->get('/cms/settings/music')->assertOk();
        $settings = app(SiteSettings::class)->get('music');
        $fixture = 'RIFF'.pack('V', 1636).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16).'data'.pack('V', 1600).str_repeat(chr(0), 1600);
        $this->post('/cms/settings/music', $settings + ['file' => UploadedFile::fake()->createWithContent('silence.wav', $fixture)])->assertSessionHasNoErrors();
        $active = app(SiteSettings::class)->get('music');
        $this->assertNotNull($active['track']);
        $url = '/music/'.$active['track'];
        $this->post('/logout');
        $this->get('/')->assertSee($url)->assertSee('Putar musik');
        $this->get('/en/now')->assertSee('Play music');
        $this->get($url, ['Range' => 'bytes=0-43'])->assertStatus(206);
        $active['enabled'] = 0;
        $this->actingAs($admin)->post('/cms/settings/music', $active)->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->get($url)->assertNotFound();
        $this->get('/')->assertDontSee($url);
    }

    public function test_invalid_files_volume_and_unknown_tracks_are_rejected(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/cms/settings/music', ['file' => UploadedFile::fake()->create('song.mp3', 2, 'text/plain'), 'track' => 'x.mp3', 'volume' => 101])->assertSessionHasErrors(['file', 'track', 'volume']);
    }

    public function test_section_effect_can_be_selected_and_disabled(): void
    {
        $this->actingAs(User::factory()->create());
        $settings = app(SiteSettings::class)->get('sections');
        $settings['transition'] = 'rush';
        $this->post('/cms/settings/sections', $settings)->assertSessionHasNoErrors();
        $this->get('/')->assertSee('data-transition="rush"', false);
        $settings['transition'] = 'fade';
        $this->post('/cms/settings/sections', $settings)->assertSessionHasNoErrors();
        $this->get('/')->assertSee('data-transition="fade"', false);
        $this->get('/en/now')->assertSee('data-transition="off"', false);
        $settings['animation'] = 0;
        $this->post('/cms/settings/sections', $settings)->assertSessionHasNoErrors();
        $this->get('/')->assertSee('data-transition="off"', false);
    }
}
