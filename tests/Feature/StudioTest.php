<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudioTest extends TestCase
{
    use RefreshDatabase;

    public function test_setup_and_login(): void
    {
        $this->get('/cms')->assertRedirect('/login');
        $this->get('/login')->assertSee('Buat akun admin');
        $data = ['email' => 'owner@example.test', 'password' => fake()->password(18, 22)];
        $this->post('/login', $data + ['password_confirmation' => $data['password']])->assertRedirect('/cms');
        $this->get('/cms')->assertOk()->assertSee('Studio');
        $this->get('/cms/edit')->assertOk();
        $this->post('/logout')->assertRedirect('/');
        $this->post('/login', array_merge($data, ['email' => 'other@example.test']))->assertSessionHasErrors();
        $this->assertDatabaseCount('users', 1);
        $this->post('/login', $data)->assertRedirect('/cms');
    }

    public function test_editorial_lifecycle(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $data = ['topic' => 'research', 'title_id' => 'Judul riset', 'body_id' => 'Hasil **riset**', 'cover' => 'none', 'action' => 'draft', 'link' => 'https://example.org', 'journal' => 'Jurnal uji'];
        $this->post('/cms/save', $data)->assertRedirect('/login');
        $this->actingAs($user)->post('/cms/save', $data + ['image' => UploadedFile::fake()->image('cover.jpg')])->assertSessionHasNoErrors();
        $item = Entry::where('title_id', 'Judul riset')->firstOrFail();
        $this->get('/cms/edit/'.$item->id)->assertOk()->assertSee('Judul riset');
        $path = '/id/read/'.$item->slug;
        $this->get($path)->assertSee('Pratinjau draf');
        $this->post('/logout');
        $this->get($path)->assertNotFound();
        $this->get('/cover/'.$item->id)->assertNotFound();
        $this->get('/id/writing?q=Judul')->assertDontSee('Judul riset');
        $data['cover'] = 'keep';
        $data['action'] = 'live';
        $this->actingAs($user)->post('/cms/save/'.$item->id, $data)->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->get('/id/research')->assertSee('Judul riset');
        $this->get('/en/read/'.$item->slug)->assertSee('Available in Indonesian.')->assertSee('<strong>riset</strong>', false);
        $this->get('/cover/'.$item->id)->assertOk();
        $this->actingAs($user)->post('/cms/archive/'.$item->id);
        $this->get('/id/research')->assertDontSee('Judul riset');
    }

    public function test_pages_and_translations(): void
    {
        foreach (['/', '/en', '/id/about', '/en/now', '/id/writing?topic=music', '/en/research'] as $path) {
            $this->get($path)->assertOk();
        }
        $this->get('/en')->assertSee('The art of waiting');
        $this->get('/id')->assertSee('Seni menjual');
        $home = Entry::where('slug', 'home')->firstOrFail();
        $this->actingAs(User::factory()->create())->get('/cms/edit/'.$home->id)->assertOk();
        $this->post('/cms/save/'.$home->id, ['title_id' => 'Hai', 'title_en' => 'Hi', 'body_id' => 'Uji lokal', 'body_en' => 'Local test', 'action' => 'live'])->assertSessionHasNoErrors();
        $this->get('/')->assertSee('Uji lokal');
        $this->get('/en')->assertSee('Local test');
    }
}
