<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingsController extends Controller
{
    public function index(string $group = 'identity'): View
    {
        if (str_starts_with($group, 'page-')) {
            $key = substr($group, 5);
            $schema = config('pages')[$key] ?? null;
            abort_unless($schema, 404);
            $values = app(SiteSettings::class)->pageSettings($key);
            $history = DB::table('site_settings')->where('area', $group)->latest('id')->first() ? [$group => true] : [];
            $pageEntry = Entry::where('topic', 'page')->where('slug', $key)->first();
            $example = $key === 'read' ? Entry::published()->first() : null;

            return view('page-settings', compact('group', 'key', 'schema', 'values', 'history', 'pageEntry', 'example'));
        }
        abort_unless(isset(SiteSettings::AREAS[$group]), 404);
        $values = $group === 'art' ? [] : app(SiteSettings::class)->get($group);
        $choices = $group === 'portfolio' ? Entry::published()->where('topic', 'research')->get() : ($group === 'sections' ? Entry::published()->whereNotIn('topic', ['notes', 'research'])->get() : []);
        $media = DB::table('illustrations')->latest('id')->get();
        $history = DB::table('site_settings')->whereIn('area', $group === 'art' ? array_map(fn (int $i): string => 'art'.$i, array_keys(SiteSettings::SLOTS)) : [$group])->latest('id')->get()->groupBy('area');

        return view('settings', compact('choices', 'group', 'values', 'media', 'history'));
    }

    public function audio(string $track): BinaryFileResponse
    {
        $config = app(SiteSettings::class);
        $music = $config->get('music');
        $active = $music['enabled'] && $music['track'] === $track;
        abort_unless($active || (auth()->check() && isset($config->tracks()[$track])), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists('music/'.$track), 404);
        $mime = match (pathinfo($track, PATHINFO_EXTENSION)) {
            'mp3' => 'audio/mpeg','ogg' => 'audio/ogg','wav' => 'audio/wav','m4a' => 'audio/mp4',
        };

        return response()->file($disk->path('music/'.$track), ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    private function saveMusic(Request $r): RedirectResponse
    {
        $tracks = app(SiteSettings::class)->tracks();
        $v = $r->validate([
            'file' => 'nullable|file|max:32768|mimetypes:audio/mpeg,audio/ogg,application/ogg,audio/wav,audio/x-wav,audio/mp4,audio/x-m4a|extensions:mp3,ogg,wav,m4a',
            'track' => ['nullable', 'required_without:file', Rule::in(array_keys($tracks))],
            'title' => 'nullable|string|max:140', 'enabled' => 'required|boolean', 'loop' => 'required|boolean', 'autoplay' => 'required|boolean', 'volume' => 'required|integer|min:1|max:100',
        ], ['track.required_without' => 'Unggah lagu atau pilih lagu dari daftar.', 'file.mimetypes' => 'Pilih berkas audio MP3, M4A, WAV atau OGG.']);
        unset($v['file']);
        if ($file = $r->file('file')) {
            $ext = match ($file->getMimeType()) {
                'audio/mpeg' => 'mp3','audio/ogg','application/ogg' => 'ogg','audio/wav','audio/x-wav' => 'wav','audio/mp4','audio/x-m4a' => 'm4a',
            };
            $v['track'] = Str::random(40).'.'.$ext;
            $v['title'] = $v['title'] ?? mb_substr(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 0, 140);
            abort_unless($file->storeAs('music', $v['track'], 'local'), 500);
        } else {
            $v['title'] = $v['title'] ?? $tracks[$v['track']];
        }

        return $this->record('music', $v);
    }

    public function image(int $id): StreamedResponse
    {
        abort_unless(auth()->check() || app(SiteSettings::class)->active($id), 404);
        $file = DB::table('illustrations')->find($id);
        abort_unless($file, 404);

        return Storage::disk('local')->response($file->path, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    private function savePage(Request $r, string $area, array $base, In $target): RedirectResponse
    {
        $key = substr($area, 5);
        $schema = config('pages.'.$key);
        $blocks = array_keys($schema['blocks']);
        $allowed = [...$blocks, ...array_keys($schema['options']), 'header', 'footer', 'secret', 'night'];
        $rules = [
            'positions' => 'required|array:'.implode(',', $blocks).'|size:'.count($blocks),
            'positions.*' => 'required|integer|min:1|max:99',
            'hidden' => 'array', 'hidden.*' => Rule::in($allowed),
            'overrides' => 'array:'.implode(',', $schema['labels']),
            'overrides.*' => 'array:0,1', 'overrides.*.*' => 'nullable|string|max:180',
        ];
        if (isset($base['limit'])) {
            $rules['limit'] = 'required|integer|min:1|max:24';
        }
        if (isset($schema['categories'])) {
            $rules += ['omit' => 'array', 'omit.*' => Rule::in(array_keys(app(SiteSettings::class)->get('topics')))];
        }
        if ($key === 'about') {
            $rules += ['primary' => ['required', $target], 'secondary' => ['required', $target]];
        }
        if ($key === 'research') {
            $rules['mode'] = 'required|in:empty,always';
        }
        if ($key === 'read') {
            $rules['mode'] = 'required|in:latest,topic';
        }
        if (isset($schema['module']) && $r->boolean('custom')) {
            $defaults = app(SiteSettings::class)->defaults[$schema['module']];
            $rules['module'] = 'required|array:'.implode(',', array_keys($defaults));
            foreach ($defaults as $field => $value) {
                if ($field === 'omit') {
                    $rules['module.omit'] = 'array';
                    $rules['module.omit.*'] = 'integer|min:0|max:'.($key === 'research' ? 2 : 3);
                } elseif (is_array($value)) {
                    $rules['module.'.$field] = 'required|array:0,1|size:2';
                    $rules['module.'.$field.'.*'] = 'required|string|max:320';
                } else {
                    $rules['module.'.$field] = 'required|integer|min:0|max:88';
                }
            }
        }
        $data = $r->validate($rules);
        if (isset($data['module'])) {
            $data['module'] += ['omit' => []];
        }

        return $this->record($area, $data + $base);
    }

    private function record(string $area, array $data): RedirectResponse
    {
        DB::table('site_settings')->insert(['area' => $area, 'payload' => json_encode($data, JSON_THROW_ON_ERROR), 'created_at' => now()]);
        app()->forgetInstance(SiteSettings::class);
        $path = str_starts_with($area, 'art') ? 'art#'.$area : $area;

        return redirect('/cms/settings/'.$path)->with('status', 'Perubahan tersimpan di situs lokal.');
    }

    public function save(Request $r, string $area): RedirectResponse
    {
        abort_unless(isset(app(SiteSettings::class)->defaults[$area]), 404);
        $base = app(SiteSettings::class)->defaults[$area];
        $action = $r->input('operation', 'save');
        if ($action === 'undo') {
            $previous = DB::table('site_settings')->where('area', $area)->latest('id')->skip(1)->first();
            $data = $previous ? json_decode($previous->payload, true) : ((str_starts_with($area, 'page-') || str_starts_with($area, 'art')) ? [] : $base);
            if ($area === 'topics') {
                $data += app(SiteSettings::class)->get('topics');
            }

            return $this->record($area, $data);
        }
        if ($action === 'reset') {
            if (str_starts_with($area, 'page-') || str_starts_with($area, 'art')) {
                return $this->record($area, []);
            }

            return $this->record($area, $area === 'topics' ? $base + app(SiteSettings::class)->get('topics') : $base);
        }
        if ($area === 'portfolio') {
            $rules = [
                'name' => 'nullable|string|max:110',
                'title' => 'required|array:0,1|size:2', 'title.*' => 'required|string|max:100',
                'affiliation' => 'array:0,1', 'affiliation.*' => 'nullable|string|max:200',
                'profiles' => 'array:'.implode(',', array_keys(SiteSettings::PROFILES)),
                'profiles.*' => 'nullable|url:https|max:500',
                'places' => 'array', 'places.*' => 'in:home,research,about',
                'mode' => 'required|in:latest,picked,only',
                'selected' => 'array|max:12', 'selected.*' => ['integer', 'distinct', Rule::exists('entries', 'id')->where(fn ($query) => $query->where('topic', 'research')->where('published_at', '<=', now()))],
                'rank' => 'array', 'rank.*' => 'integer|min:1|max:999',
            ];
            $data = $r->validate($rules);
            $ids = collect($data['selected'] ?? [])->map(fn ($id) => (int) $id)->sortBy(fn ($id) => $data['rank'][$id] ?? 999)->values()->all();
            unset($data['rank']);
            $data['selected'] = $ids;
            $data['places'] = array_values($data['places'] ?? []);
            $data['profiles'] = ($data['profiles'] ?? []) + $base['profiles'];
            $data['affiliation'] = ($data['affiliation'] ?? []) + $base['affiliation'];

            return $this->record($area, $data + $base);
        }
        if ($area === 'music') {
            return $this->saveMusic($r);
        }
        $target = Rule::in(array_keys(app(SiteSettings::class)->targets()));
        if (str_starts_with($area, 'page-')) {
            return $this->savePage($r, $area, $base, $target);
        }
        if (str_starts_with($area, 'art')) {
            $v = $r->validate(['label' => 'required|array:0,1|size:2', 'label.*' => 'required|string|max:90', 'asset' => 'nullable|integer|exists:illustrations,id', 'show' => 'required|boolean', 'target' => ['required', $target], 'effect' => ['required', Rule::in(array_keys(SiteSettings::EFFECTS))], 'file' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:4096|dimensions:max_width=4096,max_height=4096']);
            unset($v['file']);
            if ($r->filled('library_id') && ! $r->hasFile('file')) {
                $r->validate(['library_id' => 'integer']);
                $media = DB::table('media_assets')->where('id', $r->integer('library_id'))->where('kind', 'image')->where('archived', false)->first();
                if (! $media || ! Storage::disk('local')->exists($media->path)) {
                    return back()->withErrors(['asset' => 'Pilih gambar aktif dari pustaka.']);
                }
                $v['asset'] = DB::table('illustrations')->where('path', $media->path)->value('id') ?? DB::table('illustrations')->insertGetId(['path' => $media->path, 'name' => mb_substr($media->title, 0, 180), 'created_at' => now()]);
            }
            if ($r->hasFile('file')) {
                $file = $r->file('file');
                $path = $file->store('illustrations', 'local');
                abort_unless($path, 500);
                LibraryController::register($path, $file->getClientOriginalName());
                $v['asset'] = DB::table('illustrations')->insertGetId(['path' => $path, 'name' => mb_substr($file->getClientOriginalName(), 0, 180), 'created_at' => now()]);
            }

            return $this->record($area, $v);
        }
        $rules = [];
        foreach (app(SiteSettings::class)->get($area) as $k => $value) {
            if (is_array($value) && isset($value[0]) && is_string($value[0]) && ! in_array($k, ['hidden', 'links', 'order', 'omit', 'positions'])) {
                $rules[$k] = 'required|array:0,1|size:2';
                $rules[$k.'.*'] = 'required|string|max:'.($k === 'description' || in_array($area, ['desk', 'shelf', 'focus', 'words']) ? 320 : 120);
            }
        }
        if ($area === 'identity') {
            $rules['adminLink'] = 'required|boolean';
        }
        if ($area === 'sections') {
            $rules += ['transition' => 'sometimes|required|in:rush,rise,fade,off', 'hidden' => 'array', 'hidden.*' => 'in:hero,feature,interests,shelf,desk,header,footer,latest,notes,research,primary,secondary,secret,night', 'limit' => 'required|integer|min:1|max:12', 'notes' => 'required|integer|min:1|max:10', 'primary' => ['required', $target], 'secondary' => ['required', Rule::in([...array_keys(app(SiteSettings::class)->targets()), 'random'])],
                'featured' => ['nullable', 'integer', Rule::exists('entries', 'id')->whereNotIn('topic', ['page', 'research', 'notes'])],
                'positions' => 'required|array:'.implode(',', array_keys(SiteSettings::BLOCKS)).'|size:'.count(SiteSettings::BLOCKS), 'positions.*' => 'required|integer|min:1|max:99',
                'omit' => 'array', 'omit.*' => Rule::in(array_keys(app(SiteSettings::class)->get('topics'))), 'animation' => 'required|boolean'];
        }
        if (in_array($area, ['desk', 'shelf', 'focus'])) {
            $rules += ['omit' => 'array', 'omit.*' => 'integer|min:0|max:'.($area === 'focus' ? 2 : 3)];
            if ($area === 'desk') {
                foreach (range(0, 3) as $n) {
                    foreach (['x', 'y'] as $axis) {
                        $rules[$axis.$n] = 'required|integer|min:0|max:88';
                    }
                }
            }
        }
        if ($area === 'menu') {
            $rules += ['hidden' => 'array', 'hidden.*' => 'in:writing,research,now,about,search', 'order' => 'required|array:writing,research,now,about|size:4', 'order.*' => 'integer|required|min:1|max:99', 'links' => 'array|max:20', 'links.*' => 'array:id,en,url', 'links.*.id' => 'required|string|max:60', 'links.*.en' => 'required|string|max:60', 'links.*.url' => 'required|url:http,https|max:500'];
        }
        $v = $r->validate($rules);
        if ($area === 'topics' && ($r->filled('new_id') || $r->filled('new_en'))) {
            $r->validate(['new_id' => 'required|string|max:60', 'new_en' => 'required|string|max:60']);
            $v['cat'.bin2hex(random_bytes(4))] = [$r->input('new_id'), $r->input('new_en')];
        }

        return $this->record($area, $v + $base);
    }
}
