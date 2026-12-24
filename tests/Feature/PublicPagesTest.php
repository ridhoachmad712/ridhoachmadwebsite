<?php

namespace Tests\Feature;

use App\Models\Entry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_switch_keeps_search_and_article_location(): void
    {
        Entry::create(['topic' => 'game', 'slug' => 'retro', 'title_id' => 'Retro', 'body_id' => 'Konsol', 'published_at' => now(), 'cover' => 'none']);
        Entry::create(['topic' => 'music', 'slug' => 'retro-music', 'title_id' => 'Retro Music', 'body_id' => 'Musik', 'published_at' => now(), 'cover' => 'none']);
        $this->get('/id/writing?topic=game&q=Retro')->assertOk()->assertSee('/en/writing?q=Retro&topic=game')->assertSee('/id/read/retro')->assertDontSee('Retro Music');
        $this->get('/id/read/retro')->assertOk()->assertSee('/en/read/retro')->assertSee('Retro Music')->assertSee('Ukuran teks');
    }

    public function test_research_lists_published_papers_and_uses_questions_when_empty(): void
    {
        $this->get('/id/research')->assertOk()->assertSee('Sorotan riset');
        Entry::create(['topic' => 'research', 'slug' => 'study', 'title_id' => 'Studi konsumen', 'body_id' => 'Ringkasan', 'journal' => 'Jurnal contoh', 'published_at' => now(), 'cover' => 'none']);
        $this->get('/id/research')->assertSee('Jurnal contoh')->assertSee('/id/read/study')->assertDontSee('Belum ada publikasi');
    }

    public function test_profile_pages_share_home_content_and_navigation(): void
    {
        $this->get('/en/now')->assertOk()->assertSee('On my shelf')->assertSee('/id/now');
        $this->get('/id/about')->assertOk()->assertSee('Meja digital saya')->assertSee('/en/about');
    }
}
