<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use App\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_designs_require_login_and_reject_unknown_blocks(): void
    {
        $this->get('/cms/settings/page-writing')->assertRedirect('/login');
        $this->post('/cms/settings/page-about', [])->assertRedirect('/login');
        $this->actingAs(User::factory()->create());
        foreach (config('pages') as $key => $schema) {
            $this->get('/cms/settings/page-'.$key)->assertOk()->assertSee($schema['name']);
        }
        $data = app(SiteSettings::class)->pageSettings('writing');
        $data['positions']['invalid'] = 1;
        $data['limit'] = 0;
        $this->post('/cms/settings/page-writing', $data)->assertSessionHasErrors(['positions', 'limit']);
        $this->assertDatabaseCount('site_settings', 0);
    }

    public function test_now_has_independent_content_order_and_art(): void
    {
        $this->actingAs(User::factory()->create());
        $cfg = app(SiteSettings::class);
        $data = $cfg->pageSettings('now');
        $data['custom'] = 1;
        $data['module'] = $cfg->get('shelf');
        $data['module']['headline'] = ['Rak khusus', 'Custom shelf'];
        $data['positions']['intro'] = 9;
        $this->post('/cms/settings/page-now', $data)->assertSessionHasNoErrors();
        $this->post('/cms/settings/art24', array_replace($cfg->get('art24'), ['show' => 0, 'target' => 'home']))->assertSessionHasNoErrors();
        $this->get('/id/now')->assertSeeInOrder(['Rak khusus', 'class="wrap intro"'], false)->assertDontSee('piece-15');
        $this->get('/en/now')->assertSee('Custom shelf');
        $this->get('/')->assertDontSee('Rak khusus')->assertSee('piece-15');
        $this->post('/cms/settings/page-now', ['operation' => 'undo']);
        $this->get('/id/now')->assertDontSee('Rak khusus');
    }

    public function test_reader_controls_are_independent_and_recommendations_are_filtered(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (['one' => 'game', 'two' => 'game', 'three' => 'music'] as $slug => $topic) {
            Entry::create(['slug' => $slug, 'topic' => $topic, 'title_id' => 'Judul '.$slug, 'body_id' => 'Isi '.$slug, 'cover' => '7', 'published_at' => now()]);
        }
        $data = app(SiteSettings::class)->pageSettings('read');
        $data['hidden'] = ['progress', 'cover', 'copy'];
        $data['mode'] = 'topic';
        $data['overrides'] = ['moreReading' => ['Serupa', null]];
        $this->post('/cms/settings/page-read', $data)->assertSessionHasNoErrors();
        $this->get('/id/read/one')->assertSee('Serupa')->assertSee('Judul two')->assertDontSee('Judul three')->assertDontSee('id="progress"', false)->assertDontSee('id="copy"', false)->assertSee('id="size"', false);
        $this->get('/en/read/one')->assertSee('More to read');
    }

    public function test_question_visibility_and_custom_labels_do_not_affect_home(): void
    {
        $this->actingAs(User::factory()->create());
        $data = app(SiteSettings::class)->pageSettings('research');
        $data['hidden'] = ['questions', 'header'];
        $data['overrides'] = ['publications' => ['Arsip jurnal', 'Journal archive']];
        $this->post('/cms/settings/page-research', $data)->assertSessionHasNoErrors();
        $this->get('/id/research')->assertSee('Arsip jurnal')->assertDontSee('Sorotan riset')->assertDontSee('<header', false);
        $this->get('/')->assertSee('Sorotan riset')->assertSee('<header', false);
    }
}
