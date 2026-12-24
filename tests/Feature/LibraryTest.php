<?php

namespace Tests\Feature;

use App\ArticleContent;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_library_and_existing_uploads(): void
    {
        Storage::fake('local');
        $this->get('/cms/media')->assertRedirect('/login');
        $this->getJson('/cms/library')->assertUnauthorized();
        $this->patchJson('/cms/library/1', [])->assertUnauthorized();
        $file = UploadedFile::fake()->image('old.png');
        $file->store('covers', 'local');
        $file->store('illustrations', 'local');
        $this->actingAs(User::factory()->create());
        $this->get('/cms/media')->assertOk()->assertSee('Pustaka media');
        $assets = $this->getJson('/cms/library')->assertOk()->assertJsonCount(2)->json();
        $this->getJson('/cms/library')->assertJsonCount(2);
        foreach ($assets as $asset) {
            $this->get($asset['src'])->assertOk();
        }
        $this->post('/logout');
        foreach ($assets as $asset) {
            $this->get($asset['src'])->assertNotFound();
        }
    }

    public function test_shared_assets_survive_archiving_until_last_public_use(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->postJson('/cms/article-media', ['kind' => 'image', 'file' => UploadedFile::fake()->image('music.png')])->assertOk();
        $asset = $this->getJson('/cms/library')->assertJsonCount(1)->json('0');
        $this->assertSame('music.png', $asset['filename']);
        $body = ArticleContent::PREFIX.'<figure data-src="'.$asset['src'].'" data-kind="image"></figure>';
        foreach (['Satu', 'Dua'] as $title) {
            $this->post('/cms/save', ['action' => 'live', 'title_id' => $title, 'body_id' => $body, 'topic' => 'music', 'cover' => 'library', 'library_id' => $asset['id']])->assertSessionHasNoErrors();
        }
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->getJson('/cms/library')->assertJsonCount(4, '0.usage');
        $url = '/cms/library/'.$asset['id'];
        $update = ['title' => 'Lagu', 'alt' => 'Koleksi', 'caption' => 'Ilustrasi', 'archived' => true];
        $this->patchJson($url, $update)->assertOk();
        $this->getJson('/cms/library')->assertJsonPath('0.title', 'Lagu');
        $this->post('/cms/archive/'.Entry::where('title_id', 'Satu')->firstOrFail()->id);
        $this->post('/logout');
        $this->get($asset['src'])->assertOk();
        $second = Entry::where('title_id', 'Dua')->firstOrFail();
        $this->get('/cover/'.$second->id)->assertOk();
        $this->actingAs($user)->post('/cms/archive/'.$second->id);
        $this->post('/logout');
        $this->get($asset['src'])->assertNotFound();
        $this->get('/cover/'.$second->id)->assertNotFound();
        $update['archived'] = false;
        $this->actingAs($user)->patchJson($url, $update)->assertOk();
        $this->assertDatabaseHas('media_assets', ['archived' => false, 'alt' => 'Koleksi']);
    }

    public function test_cover_can_be_reused_in_an_article_and_video_cannot_be_a_cover(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $path = UploadedFile::fake()->image('cover.jpg')->store('covers', 'local');
        $asset = $this->getJson('/cms/library')->json('0');
        $this->postJson('/cms/article-media', ['kind' => 'video', 'file' => UploadedFile::fake()->create('movie.mp4', 23, 'video/mp4')])->assertOk();
        $data = ['topic' => 'film', 'title_id' => 'Film baru', 'action' => 'live', 'cover' => 'library', 'library_id' => DB::table('media_assets')->where('kind', 'video')->value('id'), 'body_id' => ArticleContent::PREFIX.'<figure data-kind="image" data-src="'.$asset['src'].'"></figure>'];
        $this->post('/cms/save', $data)->assertSessionHasErrors('cover');
        $data['cover'] = 'none';
        $this->post('/cms/save', $data)->assertRedirect();
        $this->getJson('/cms/library')->assertJsonCount(1, '1.usage');
        $this->post('/logout');
        $this->get($asset['src'])->assertOk();
    }
}
