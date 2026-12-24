<?php

namespace Tests\Feature;

use App\Http\Controllers\LibraryController;
use App\Models\Entry;
use App\Models\User;
use App\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_can_reorder_sections_and_translate_shelf(): void
    {
        $this->actingAs(User::factory()->create());
        $config = app(SiteSettings::class);
        $section = $config->get('sections');
        $section['positions']['hero'] = 24;
        $section['hidden'] = ['footer', 'latest'];
        $this->post('/cms/settings/sections', $section)->assertSessionHasNoErrors();
        $shelf = $config->get('shelf');
        $shelf['headline'] = ['Koleksi saya', 'My collection'];
        $shelf['omit'] = [0];
        $this->post('/cms/settings/shelf', $shelf)->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->get('/')->assertSeeInOrder(['Koleksi saya', 'id="hero"'], false)->assertDontSee('Hollow Knight')->assertDontSee('<footer>', false)->assertDontSee('Tulisan terbaru');
        $this->get('/en')->assertSee('My collection');
    }

    public function test_library_images_can_be_assigned_to_the_skyline_and_archived_images_are_rejected(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $path = UploadedFile::fake()->image('sky.png')->store('article-media', 'local');
        LibraryController::register($path);
        $data = app(SiteSettings::class)->get('art20') + ['library_id' => DB::table('media_assets')->value('id')];
        $this->post('/cms/settings/art20', $data)->assertSessionHasNoErrors();
        $id = DB::table('illustrations')->where('path', $path)->value('id');
        $this->assertNotNull($id);
        DB::table('media_assets')->update(['archived' => true]);
        $this->post('/cms/settings/art20', $data)->assertSessionHasErrors('asset');
        $this->post('/logout');
        $this->get('/')->assertSee('/illustration/'.$id);
        $this->get('/illustration/'.$id)->assertOk();
    }

    public function test_featured_draft_and_future_research_are_not_public(): void
    {
        $this->actingAs(User::factory()->create());
        $entry = Entry::create(['slug' => 'draft-test', 'title_id' => 'Privat', 'body_id' => 'Draf', 'topic' => 'game', 'cover' => '7']);
        Entry::create(['slug' => 'future-test', 'title_id' => 'Riset rahasia', 'body_id' => 'Terjadwal', 'topic' => 'research', 'cover' => 'none', 'published_at' => now()->addDay()]);
        $data = app(SiteSettings::class)->get('sections');
        $data['featured'] = $entry->id;
        $this->post('/cms/settings/sections', $data)->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->get('/')->assertDontSee('Privat')->assertDontSee('Riset rahasia');
        $entry->update(['published_at' => now()]);
        $this->get('/')->assertSee('Privat');
    }
}
