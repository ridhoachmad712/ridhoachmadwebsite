<?php

namespace App\Http\Controllers;

use App\ArticleContent;
use App\Models\Entry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ArticleMediaController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->validate(['kind' => 'required|in:image,video', 'file' => $request->input('kind') === 'image' ? 'required|image|mimes:png,jpg,jpeg,webp|max:8192|dimensions:max_width=6000,max_height=6000' : 'required|file|mimetypes:video/mp4,video/webm|max:65536']);
        $file = $request->file('file');
        $extension = match ($file->getMimeType()) {
            'image/png' => 'png','image/jpeg' => 'jpg','image/webp' => 'webp','video/mp4' => 'mp4','video/webm' => 'webm',default => abort(422)
        };
        $path = $file->storeAs('article-media', Str::random(40).'.'.$extension, 'local');
        abort_unless($path, 500);

        LibraryController::register($path, $file->getClientOriginalName());

        return response()->json(['src' => '/'.$path]);
    }

    public function show(string $file): BinaryFileResponse
    {
        $path = str_contains($file, '/') ? $file : 'article-media/'.$file;
        $src = 'article-media/'.$file;
        abort_unless(Storage::disk('local')->exists($path), 404);
        if (! auth()->check()) {
            $needle = '%data-src="/'.$src.'"%';
            $allowed = Entry::where('published_at', '<=', now())->whereNotIn('slug', ['home', 'research'])->where(function ($query) use ($needle): void {
                $query->where('body_id', 'like', $needle)->orWhere('body_en', 'like', $needle);
            })->get()->contains(function (Entry $entry) use ($src): bool {
                foreach (['id', 'en'] as $lang) {
                    $raw = $entry->body($lang);
                    if (str_starts_with($raw ?? '', ArticleContent::PREFIX) && str_contains(ArticleContent::render($raw), 'data-src="/'.$src.'"')) {
                        return true;
                    }
                }

                return false;
            });
            abort_unless($allowed, 404);
        }

        return response()->file(Storage::disk('local')->path($path), ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
