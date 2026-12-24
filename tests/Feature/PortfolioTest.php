<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use App\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    public function test_portfolio_requires_auth_and_rejects_invalid_links_and_unpublished_selections(): void
    {
        $this->get('/cms/settings/portfolio')->assertRedirect('/login');
        $this->post('/cms/settings/portfolio')->assertRedirect('/login');
        $this->actingAs(User::factory()->create());
        $data = app(SiteSettings::class)->get('portfolio');
        $data['profiles']['scholar'] = 'javascript:alert(1)';
        $data['selected'] = [Entry::create(['topic' => 'research', 'slug' => 'hidden-paper'])->id, Entry::where('topic', 'game')->firstOrFail()->id];
        $this->post('/cms/settings/portfolio', $data)->assertSessionHasErrors(['profiles.scholar', 'selected.0', 'selected.1']);
    }

    public function test_curated_order_profile_placement_and_archiving(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (['alpha', 'beta', 'gamma'] as $slug) {
            $papers[$slug] = Entry::create(['slug' => $slug, 'topic' => 'research', 'title_id' => 'Kajian '.$slug, 'body_id' => 'Abstrak', 'published_at' => now(), 'publication_year' => 2022]);
        }
        $this->get('/cms/settings/portfolio')->assertSee('Kajian gamma');
        $data = app(SiteSettings::class)->get('portfolio');
        $data['profiles']['sinta'] = 'https://example.org/profile';
        $data['places'] = ['research', 'home'];
        $data['mode'] = 'only';
        $data['selected'] = [$papers['alpha']->id, $papers['beta']->id];
        $data['rank'] = [$papers['alpha']->id => 2, $papers['beta']->id => 1];
        $this->post('/cms/settings/portfolio', $data)->assertSessionHasNoErrors();
        $this->post('/logout');
        foreach (['/', '/id/research'] as $url) {
            $this->get($url)->assertSeeInOrder(['Kajian beta', 'Kajian alpha'])->assertDontSee('Kajian gamma')->assertSee('https://example.org/profile')->assertSee('2022');
        }
        $this->get('/en/about')->assertDontSee('https://example.org/profile');
        $papers['beta']->update(['published_at' => null]);
        $this->get('/')->assertDontSee('Kajian beta');
        $this->get('/id/research')->assertDontSee('Kajian beta');
    }
}
