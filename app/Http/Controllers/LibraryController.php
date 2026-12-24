<?php

namespace App\Http\Controllers;

use App\Models\Entry;
use App\SiteSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class LibraryController extends Controller
{
    public static function register(string $path, ?string $name = null): void
    {
        $disk = Storage::disk('local');
        if (! preg_match('~^(article-media|covers|illustrations)/[a-zA-Z0-9]{40}\.(png|jpg|jpeg|webp|mp4|webm)$~D', $path) || ! $disk->exists($path)) {
            return;
        }
        $video = in_array(pathinfo($path, PATHINFO_EXTENSION), ['mp4', 'webm']);
        $dimensions = $video ? false : @getimagesize($disk->path($path));
        $filename = mb_substr($name ?: basename($path), 0, 240);
        $title = $name ? pathinfo($filename, PATHINFO_FILENAME) : ($video ? 'Video ' : 'Gambar ').substr(basename($path), 0, 7);
        DB::table('media_assets')->insertOrIgnore(['path' => $path, 'filename' => $filename, 'title' => $title ?: $filename, 'kind' => $video ? 'video' : 'image', 'bytes' => $disk->size($path), 'dimensions' => $dimensions ? $dimensions[0].' × '.$dimensions[1] : null, 'created_at' => Carbon::createFromTimestampUTC($disk->lastModified($path))]);
    }

    public function index(SiteSettings $settings): JsonResponse
    {
        $disk = Storage::disk('local');
        $indexed = DB::table('media_assets')->pluck('path')->flip();
        $art = DB::table('illustrations')->get()->keyBy('path');
        foreach (['article-media', 'covers', 'illustrations'] as $folder) {
            foreach ($disk->files($folder) as $path) {
                if (! isset($indexed[$path])) {
                    self::register($path, $art[$path]->name ?? null);
                }
            }
        }
        $items = DB::table('media_assets')->latest('created_at')->latest('id')->get();
        $usage = [];
        foreach (Entry::query()->cursor() as $entry) {
            $ref = ['label' => $entry->title_id ?: $entry->title_en, 'url' => '/cms/edit/'.$entry->id, 'state' => $entry->statusLabel()];
            if (! in_array($entry->cover, ['none', '7', '8', '9'])) {
                $usage[$entry->cover][] = $ref + ['where' => 'Sampul'];
            }
            foreach (['id', 'en'] as $lang) {
                preg_match_all('~data-src="(/article-media/[^"]+)"~', $entry->{'body_'.$lang} ?? '', $matches);
                foreach (array_unique($matches[1]) as $src) {
                    $path = substr($src, 15);
                    if (! str_contains($path, '/')) {
                        $path = 'article-media/'.$path;
                    }
                    $usage[$path][] = $ref + ['where' => 'Isi '.strtoupper($lang)];
                }
            }
        }
        foreach (SiteSettings::SLOTS as $i => $name) {
            $slot = $settings->get('art'.$i);
            if ($slot['asset'] && ($row = $art->firstWhere('id', $slot['asset']))) {
                $usage[$row->path][] = ['label' => $name, 'where' => 'Pixel art', 'state' => $slot['show'] ? 'Aktif' : 'Tersembunyi', 'url' => '/cms/settings/art#art'.$i];
            }
        }
        $result = [];
        foreach ($items as $item) {
            if (! $disk->exists($item->path)) {
                continue;
            }
            $item->src = str_starts_with($item->path, 'article-media/') ? '/'.$item->path : '/article-media/'.$item->path;
            $item->usage = $usage[$item->path] ?? [];
            $item->origin = explode('/', $item->path)[0];
            $item->date = Carbon::parse($item->created_at)->timezone('Asia/Makassar')->locale('id')->translatedFormat('d M Y · H:i');
            unset($item->path);
            $result[] = $item;
        }

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['title' => 'required|string|max:240', 'alt' => 'nullable|string|max:500', 'caption' => 'nullable|string|max:500', 'archived' => 'required|boolean']);
        abort_unless(DB::table('media_assets')->where('id', $id)->exists(), 404);
        DB::table('media_assets')->where('id', $id)->update($data);

        return response()->json(['ok' => true]);
    }
}
