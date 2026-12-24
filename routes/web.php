<?php

use App\Http\Controllers\LibraryController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StudioController;
use App\Models\Entry;
use App\SiteSettings;

Route::get('/music/{track}', [SettingsController::class, 'audio'])->where('track', '[a-zA-Z0-9]{40}\.(mp3|m4a|wav|ogg)');
Route::get('/illustration/{id}', [SettingsController::class, 'image'])->whereNumber('id');
use App\Http\Controllers\ArticleMediaController;
use App\Models\User;
use App\SearchMetadata;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/article-media/{file}', [ArticleMediaController::class, 'show'])->where('file', '(?:(?:covers|illustrations)/)?[a-zA-Z0-9]{40}\.(jpg|png|webp|mp4|webm)');
Route::get('/login', fn () => auth()->check() ? redirect('/cms') : view('login', ['setup' => ! User::exists()]))->name('login');
Route::post('/login', [StudioController::class, 'login'])->middleware('throttle:8,1');
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    });
    Route::get('/cms/settings/{group?}', [SettingsController::class, 'index']);
    Route::post('/cms/settings/{area}', [SettingsController::class, 'save']);
    Route::view('/cms/media', 'media');
    Route::get('/cms/library', [LibraryController::class, 'index']);
    Route::patch('/cms/library/{id}', [LibraryController::class, 'update'])->whereNumber('id');
    Route::get('/cms', [StudioController::class, 'index']);
    Route::get('/cms/edit/{entry?}', [StudioController::class, 'edit']);
    Route::post('/cms/article-media', [ArticleMediaController::class, 'store']);
    Route::post('/cms/preview', [StudioController::class, 'preview']);
    Route::post('/cms/restore/{entry}/{revision}', [StudioController::class, 'restore']);
    Route::post('/cms/save/{entry?}', [StudioController::class, 'save']);
    Route::post('/cms/archive/{entry}', function (Entry $entry) {
        abort_if($entry->topic === 'page', 403);
        $entry->update(['published_at' => null]);

        return redirect('/cms')->with('status', 'Tulisan dikembalikan ke draf.');
    });
});
Route::get('/cover/{entry}', function (Entry $entry) {
    abort_unless(($entry->visible() || auth()->check()) && preg_match('~^(covers|article-media|illustrations)/~', $entry->cover), 404);

    return Storage::disk('local')->response($entry->cover, null, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
});
Route::get('/sitemap.xml', function () {
    return response()->view('sitemap', ['urls' => SearchMetadata::sitemap()])
        ->header('Content-Type', 'application/xml; charset=UTF-8');
});
Route::get('/{lang?}/{section?}/{slug?}', function (Request $r, string $lang = 'id', string $section = 'home', ?string $slug = null) {
    $pages = Entry::where('topic', 'page')->get()->keyBy('slug');
    $settings = app(SiteSettings::class);
    $topics = $settings->get('topics');
    $sections = $settings->get('sections');
    $layout = $section === 'home' ? null : $settings->pageSettings($section);
    $portfolio = $settings->get('portfolio');
    $selected = $portfolio['mode'] === 'latest' ? [] : $portfolio['selected'];
    $item = null;
    $query = Entry::published();
    $q = trim($r->string('q')->toString());
    $filter = $r->string('topic')->toString();
    if ($section === 'read') {
        $item = Entry::where('slug', $slug)->where('topic', '!=', 'page')->firstOrFail();
        abort_unless($item->visible() || auth()->check(), 404);
    } else {
        abort_if($slug !== null, 404);
    }
    if ($section === 'read' && $layout['mode'] === 'topic') {
        $query->where('topic', $item->topic);
    } elseif ($section === 'writing') {
        if (isset($topics[$filter])) {
            $query->where('topic', $filter);
        }
        if ($q !== '') {
            $query->whereAny(['title_id', 'title_en', 'body_id', 'body_en', 'journal'], 'like', '%'.$q.'%');
        }
    } elseif ($section === 'research') {
        $query->where('topic', 'research');
        if ($portfolio['mode'] === 'only') {
            $query->whereIn('id', $selected);
        }
        if ($selected) {
            $order = 'CASE id ';
            foreach ($selected as $rank => $id) {
                $order .= 'WHEN '.(int) $id.' THEN '.(int) $rank.' ';
            }
            $query->reorder()->orderByRaw($order.' ELSE '.count($selected).' END')->orderByDesc('publication_year')->orderByDesc('published_at')->orderByDesc('id');
        }
    } else {
        $query->whereNotIn('topic', ['notes', 'research']);
    }
    $entries = match ($section) {
        'home' => $query->limit((int) $sections['limit'] + 1)->get(),
        'read' => $query->where('id', '!=', $item->id)->limit((int) $layout['limit'])->get(),
        'writing','research' => $query->simplePaginate((int) $layout['limit'])->withQueryString(),
        default => collect(),
    };
    $notes = Entry::published()->where('topic', 'notes')->limit((int) ($section === 'now' ? $layout['limit'] : $sections['notes']))->get();

    if ($section === 'home') {
        $featured = $sections['featured'] ? Entry::published()->whereNotIn('topic', ['notes', 'research'])->find($sections['featured']) : null;
        $featured ??= $entries->first();
        if ($featured && ! in_array('feature', $sections['hidden'])) {
            $entries = $entries->except($featured->id);
        }
        $entries = $entries->take((int) $sections['limit']);
        $research = Entry::published()->where('topic', 'research');
        $studies = $portfolio['mode'] === 'latest' ? $research->limit(3)->get() : $research->whereIn('id', $selected)->get()->sortBy(fn ($study) => array_search($study->id, $selected, true))->values();
        if (! $featured && $studies->isNotEmpty() && $portfolio['mode'] !== 'latest') {
            $featured = $studies->first();
            if (! in_array('feature', $sections['hidden']) && $studies->count() > 1) {
                $studies = $studies->slice(1)->values();
            }
        }
        $random = Entry::published()->whereNotIn('topic', ['notes', 'research'])->reorder()->inRandomOrder()->value('slug');

        return view('public', compact('section', 'item', 'featured', 'entries', 'notes', 'studies', 'lang', 'pages', 'topics', 'settings', 'sections', 'random'));
    }

    return view('public', compact('layout', 'settings', 'sections', 'entries', 'notes', 'lang', 'section', 'pages', 'topics', 'item', 'filter', 'q'));
})->where(['lang' => 'id|en', 'section' => 'home|about|writing|read|research|now']);
