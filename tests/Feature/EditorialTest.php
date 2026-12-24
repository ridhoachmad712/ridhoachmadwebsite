<?php

namespace Tests\Feature;

use App\Models\Entry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EditorialTest extends TestCase
{
    use RefreshDatabase;

    public function test_scheduled_entries_and_files_are_private_until_due(): void
    {
        Storage::fake('local');
        $future = now()->addHours(2)->startOfMinute();
        $data = ['action' => 'live', 'topic' => 'film', 'title_id' => 'Esai terjadwal', 'body_id' => 'Uji penjadwalan', 'cover' => 'none', 'image' => UploadedFile::fake()->image('file.jpg'), 'schedule' => $future->copy()->timezone('Asia/Makassar')->format('Y-m-d\TH:i')];
        $this->actingAs(User::factory()->create())->post('/cms/save', $data)->assertSessionHasNoErrors();
        $item = Entry::where('topic', 'film')->firstOrFail();
        $this->assertTrue($item->published_at->equalTo($future));
        $this->get('/cms?tab=scheduled')->assertOk()->assertSee('Esai terjadwal');
        $this->get('/cms/edit/'.$item->id)->assertOk()->assertSee($data['schedule']);
        $this->post('/logout');
        $this->get('/')->assertDontSee('Esai terjadwal');
        $this->get('/id/writing')->assertDontSee('Esai terjadwal');
        $this->get('/id/read/'.$item->slug)->assertNotFound();
        $this->get('/cover/'.$item->id)->assertNotFound();
        $this->travelTo($future);
        $this->get('/id/read/'.$item->slug)->assertOk();
        $this->get('/cover/'.$item->id)->assertOk();
        $this->get('/')->assertSee('Esai terjadwal');
    }

    public function test_markdown_preview_and_recovery(): void
    {
        $this->postJson('/cms/preview', [])->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson('/cms/preview', ['body' => '**Uji** <script>alert(1)</script>'])->assertOk()->assertSee('strong')->assertDontSee('<script>', false);
        $entry = Entry::where('topic', 'music')->firstOrFail();
        $data = ['action' => 'draft', 'topic' => 'music', 'title_id' => 'Versi baru', 'body_id' => 'Baru', 'cover' => 'keep'];
        $this->post('/cms/save/'.$entry->id, $data)->assertSessionHasNoErrors();
        $id = DB::table('revisions')->value('id');
        $this->get('/cms/edit/'.$entry->id)->assertOk()->assertSee('Riwayat versi');
        $this->post('/cms/restore/'.Entry::where('topic', 'film')->orWhere('topic', 'game')->firstOrFail()->id.'/'.$id)->assertNotFound();
        $this->post('/cms/restore/'.$entry->id.'/'.$id)->assertRedirect();
        $this->assertSame($entry->title_id, $entry->fresh()->title_id);
        $this->assertNull($entry->fresh()->published_at);
        $this->assertDatabaseCount('revisions', 2);
    }
}
