<?php

namespace Tests\Feature;

use App\ArticleContent;
use App\Models\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VisualEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_markdown_and_rich_text_rendering(): void
    {
        $this->assertStringContainsString('<strong>lama</strong>', ArticleContent::render('**lama**'));
        $data = ArticleContent::PREFIX.'<h2 style="text-align: center;">Judul</h2><p onclick="bad()">Pilihan &amp; musik <a href="https://example.org/">artikel</a></p><script>bad()</script><iframe src="https://example.org"></iframe><a href="javascript:bad()">X</a><figure data-kind="youtube" data-src="abcdefghijk"></figure><figure data-kind="vimeo" data-src="1234567"></figure>';
        $html = ArticleContent::render($data);
        $this->assertStringNotContainsString('bad()', $html);
        $this->assertStringNotContainsString('src="https://example.org"', $html);
        $this->assertStringContainsString('href="https://example.org/"', $html);
        $this->assertStringContainsString('text-align: center', $html);
        $this->assertStringContainsString('youtube-nocookie.com/embed/abcdefghijk', $html);
        $this->assertStringContainsString('player.vimeo.com/video/1234567', $html);
        $this->assertSame($html, ArticleContent::render(ArticleContent::PREFIX.$html));
    }

    public function test_media_follows_publication_status(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $this->postJson('/cms/article-media', [])->assertUnauthorized();
        $this->actingAs($owner);
        $this->postJson('/cms/article-media', ['kind' => 'image', 'file' => UploadedFile::fake()->create('x.txt', 3, 'text/plain')])->assertUnprocessable();
        $src = $this->postJson('/cms/article-media', ['kind' => 'image', 'file' => UploadedFile::fake()->image('photo.png')])->assertOk()->json('src');
        $video = $this->postJson('/cms/article-media', ['kind' => 'video', 'file' => UploadedFile::fake()->create('film.mp4', 23, 'video/mp4')])->assertOk()->json('src');
        $html = ArticleContent::PREFIX.'<p>Film</p><figure data-kind="image" data-alt="Deskripsi" data-caption="Keterangan" data-src="'.$src.'"></figure><figure data-kind="video" data-src="'.$video.'"></figure>';
        $data = ['title_id' => 'Contoh media', 'body_id' => $html, 'topic' => 'film', 'cover' => 'none', 'action' => 'draft'];
        $this->post('/cms/save', $data)->assertSessionHasNoErrors();
        $item = Entry::where('title_id', 'Contoh media')->firstOrFail();
        $this->post('/logout');
        $this->get($src)->assertNotFound();
        $this->get($video)->assertNotFound();
        $data['action'] = 'live';
        $this->actingAs($owner)->post('/cms/save/'.$item->id, $data)->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->get('/id/read/'.$item->slug)->assertSee('<video controls', false)->assertSee('Keterangan')->assertSee('alt="Deskripsi"', false);
        $this->get($src)->assertOk();
        $this->get($video)->assertOk();
        $this->actingAs($owner)->post('/cms/archive/'.$item->id);
        $this->post('/logout');
        $this->get($video)->assertNotFound();
    }
}
