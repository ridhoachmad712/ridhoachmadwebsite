<?php

namespace App\Http\Controllers;

use App\ArticleContent;
use App\Models\Entry;
use App\Models\User;
use App\SiteSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudioController extends Controller
{
    public function login(Request $r): RedirectResponse
    {
        $setup = ! User::exists();
        $data = $r->validate(['email' => 'required|email|max:255', 'password' => $setup ? 'required|string|min:12|max:72|confirmed' : 'required|string']);
        if ($setup) {
            abort_unless(app()->environment('local', 'testing') && in_array($r->ip(), ['127.0.0.1', '::1']), 403);
            DB::transaction(function () use ($data): void {
                abort_if(User::exists(), 403);
                User::create(['name' => 'Ridho Achmad'] + $data);
            });
        }
        if (! Auth::attempt($data)) {
            return back()->withErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        }
        $r->session()->regenerate();

        return redirect()->intended('/cms');
    }

    public function edit(?Entry $entry = null): View
    {
        $history = $entry ? DB::table('revisions')->where('entry_id', $entry->id)->latest('id')->limit(20)->get() : collect();

        return view('edit', ['item' => $entry ?? new Entry, 'history' => $history]);
    }

    public function preview(Request $r): JsonResponse
    {
        $d = $r->validate(['body' => 'nullable|string|max:200000']);

        return response()->json(['html' => ArticleContent::render($d['body'] ?? '')]);
    }

    private function persist(Entry $entry, array $data): void
    {
        DB::transaction(function () use ($entry, $data): void {
            if ($entry->exists) {
                DB::table('revisions')->insert(['entry_id' => $entry->id, 'snapshot' => json_encode($entry->getRawOriginal(), JSON_THROW_ON_ERROR), 'created_at' => now()]);
            }
            $entry->fill($data)->save();
        });
    }

    public function restore(Entry $entry, int $revision): RedirectResponse
    {
        $record = DB::table('revisions')->where('entry_id', $entry->id)->find($revision);
        abort_unless($record, 404);
        $data = json_decode($record->snapshot, true, 512, JSON_THROW_ON_ERROR);
        unset($data['id'],$data['created_at'],$data['updated_at'],$data['slug'],$data['published_at']);
        if ($entry->published_at && ! (($data['title_id'] && $data['body_id']) || ($data['title_en'] && $data['body_en']))) {
            return back()->withErrors(['revision' => 'Kembalikan tulisan ke draf sebelum memulihkan versi yang belum lengkap.']);
        }
        $this->persist($entry, $data);

        return redirect('/cms/edit/'.$entry->id)->with('status', 'Versi dipulihkan. Status publikasi tetap sama.');
    }

    public function index(Request $r): View
    {
        $all = Entry::where('topic', '!=', 'page')->latest('updated_at')->get();
        $pages = Entry::where('topic', 'page')->get();
        $tab = $r->string('tab')->toString();
        $items = match ($tab) {
            'page' => $pages,
            'published' => $all->filter(fn (Entry $post): bool => $post->visible()),
            'scheduled' => $all->where('published_at', '>', now()),
            'draft' => $all->whereNull('published_at'),
            'research' => $all->where('topic', 'research'),
            default => $all
        };

        return view('cms', compact('all', 'items', 'tab', 'pages'));
    }

    public function save(Request $r, ?Entry $entry = null): RedirectResponse
    {
        $entry ??= new Entry;
        $page = $entry->topic === 'page';
        $rules = ['action' => 'required|in:draft,live'];
        foreach (['id', 'en'] as $lang) {
            $rules['title_'.$lang] = ($page ? 'required' : 'nullable').'|string|max:220';
            $rules['body_'.$lang] = ($page ? 'required' : 'nullable').'|string|max:200000';
        }
        if (! $page) {
            $rules += ['schedule' => 'nullable|date_format:Y-m-d\\TH:i', 'topic' => ['required', Rule::in(array_keys(app(SiteSettings::class)->get('topics')))],
                'cover' => 'required|in:7,8,9,12,13,14,keep,none,library', 'library_id' => 'nullable|required_if:cover,library|integer', 'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:max_width=6000,max_height=6000',
                'publication_year' => 'nullable|integer|between:1800,2100', 'journal' => 'nullable|string|max:255', 'link' => 'nullable|url:https,http|max:1000'];
        }
        $data = $r->validate($rules);
        $live = $page || $data['action'] === 'live';
        unset($data['library_id']);
        unset($data['action'],$data['image']);
        $scheduled = isset($data['schedule']) ? Carbon::createFromFormat('Y-m-d\\TH:i', $data['schedule'], 'Asia/Makassar')->utc() : null;
        unset($data['schedule']);
        $title = $r->input('title_id') ?: $r->input('title_en');
        if (! $title || ($live && ! (($r->filled('title_id') && $r->filled('body_id')) || ($r->filled('title_en') && $r->filled('body_en'))))) {
            return back()->withInput()->withErrors(['title_id' => 'Draf perlu judul. Untuk terbit, isi judul dan teks dalam minimal satu bahasa.']);
        }
        if (! $page) {
            if ($r->hasFile('image')) {
                $data['cover'] = $r->file('image')->store('covers', 'local');
                abort_unless($data['cover'], 500);
                LibraryController::register($data['cover'], $r->file('image')->getClientOriginalName());
            } elseif ($data['cover'] === 'library') {
                $path = DB::table('media_assets')->where('id', $r->integer('library_id'))->where('kind', 'image')->where('archived', false)->value('path');
                if (! $path || ! Storage::disk('local')->exists($path)) {
                    return back()->withInput()->withErrors(['cover' => 'Pilih gambar yang masih aktif di pustaka media.']);
                }
                $data['cover'] = $path;
            } elseif ($data['cover'] === 'keep') {
                $data['cover'] = $entry->cover ?? 'none';
            }
            if (! $entry->exists) {
                $data['slug'] = Str::limit(Str::slug($title), 120, '').'-'.Str::lower(Str::random(7));
            }
        }
        foreach (['id', 'en'] as $lang) {
            $key = 'body_'.$lang;
            if (str_starts_with($data[$key] ?? '', ArticleContent::PREFIX)) {
                $safe = ArticleContent::render($data[$key]);
                if (trim(strip_tags($safe)) === '' && ! str_contains($safe, '<figure') && ! str_contains($safe, '<img')) {
                    return back()->withInput()->withErrors([$key => 'Isi tidak boleh kosong.']);
                }
                $data[$key] = ArticleContent::PREFIX.$safe;
            }
        }
        $data['sample'] = $entry->sample && $r->boolean('sample');
        $data['published_at'] = $live ? ($scheduled ?? ($entry->visible() ? $entry->published_at : now())) : null;
        $this->persist($entry, $data);

        return redirect('/cms/edit/'.$entry->id)->with('status', $page ? 'Halaman diperbarui.' : ($live ? ($entry->visible() ? 'Tulisan terbit di situs lokal.' : 'Jadwal penerbitan tersimpan.') : 'Draf tersimpan.'));
    }
}
