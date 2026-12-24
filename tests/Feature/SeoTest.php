<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_have_production_canonicals_and_alternates(): void
    {
        config(['app.url' => 'https://ridhoachmad.com']);
        $this->app->instance('env', 'production');
        foreach (['/' => '/', '/id' => '/', '/en' => '/en', '/id/about' => '/id/about', '/id/writing' => '/id/writing', '/en/research' => '/en/research', '/id/now' => '/id/now'] as $path => $canonical) {
            $this->get($path)->assertOk()->assertDontSee('noindex')->assertSee('rel="canonical" href="https://ridhoachmad.com'.$canonical.'"', false)->assertSee('hreflang="en"', false)->assertSee('application/ld+json');
        }
        $this->get('/login')->assertSee('noindex');
        $this->get('/id/writing?q=abc')->assertSee('noindex');
    }

    public function test_sitemap_and_articles_track_visibility_and_language(): void
    {
        config(['app.url' => 'https://ridhoachmad.com']);
        $entry = Entry::create(['topic' => 'research', 'slug' => 'example-paper', 'title_id' => 'Uji SEO', 'body_id' => 'Deskripsi halaman riset', 'published_at' => now()->addHour()]);
        $user = User::factory()->create();
        $this->app->instance('env', 'production');
        $this->get('/sitemap.xml')->assertOk()->assertDontSee('example-paper')->assertDontSee('seni-menjual-penantian')->assertDontSee('/cms');
        $this->actingAs($user)->get('/id/read/example-paper')->assertSee('noindex');
        $entry->update(['published_at' => now()]);
        $xml = $this->get('/sitemap.xml')->assertSee('/id/read/example-paper')->assertDontSee('/en/read/example-paper');
        $this->assertNotFalse(simplexml_load_string($xml->getContent()));
        $this->get('/en/read/example-paper')->assertSee('rel="canonical" href="https://ridhoachmad.com/id/read/example-paper"', false)->assertDontSee('hreflang="en"', false);
        $entry->update(['title_en' => 'Example article', 'body_en' => 'Search engine preview']);
        $this->get('/sitemap.xml')->assertSee('/en/read/example-paper');
        $this->get('/en/read/example-paper')->assertDontSee('noindex')->assertSee('content="Search engine preview"', false)->assertSee('hreflang="id"', false);
        $entry->update(['published_at' => null]);
        $this->get('/sitemap.xml')->assertDontSee('example-paper');
    }
}
