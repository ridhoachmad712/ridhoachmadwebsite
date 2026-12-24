<?php

namespace App;

use App\Models\Entry;
use Illuminate\Support\Str;

class SearchMetadata
{
    private const LANGUAGES = ['id', 'en'];

    public static function links(string $section, ?Entry $entry = null, int $number = 1): array
    {
        $origin = rtrim(config('app.url'), '/');
        $links = [];
        foreach (self::LANGUAGES as $lang) {
            if ($entry && $entry->language($lang) !== $lang) {
                continue;
            }
            $path = match ($section) {
                'home' => $lang === 'id' ? '/' : '/en',
                'read' => '/'.$lang.'/read/'.rawurlencode($entry->slug),
                default => '/'.$lang.'/'.$section,
            };
            $links[$lang] = $origin.$path.($number > 1 ? '?page='.$number : '');
        }

        return $links;
    }

    public static function sitemap(): \Generator
    {
        foreach (['home', 'writing', 'research', 'now', 'about'] as $section) {
            foreach (self::links($section) as $url) {
                yield [$url, null];
            }
        }
        foreach (Entry::published()->where('sample', false)->reorder()->lazyById(100) as $entry) {
            $modified = max($entry->published_at, $entry->updated_at)->toAtomString();
            foreach (self::links('read', $entry) as $url) {
                yield [$url, $modified];
            }
        }
    }

    public static function build(string $lang, string $section, ?Entry $item, ?Entry $page, string $label, array $labels, array $portfolio, int $number): array
    {
        $index = (int) ($lang === 'en');
        $links = self::links($section, $item, $number);
        $canonical = $links[$lang] ?? reset($links);
        $brand = $labels['brand'][$index];
        $title = $section === 'home' ? $brand : $label.' · '.$brand;
        if ($number > 1) {
            $title .= ($index ? ' · Page ' : ' · Halaman ').$number;
        }
        $text = $item ? $item->body($lang) : $page?->body($lang);
        if ($section === 'writing') {
            $text = $index ? "Browse writing and research by $brand on marketing, consumer behavior, technology, games, film and music." : "Jelajahi tulisan dan riset $brand tentang pemasaran, perilaku konsumen, teknologi, game, film, dan musik.";
        }
        $description = $section === 'home' || blank($text) ? $labels['description'][$index] : Str::limit(Str::squish(ArticleContent::plain($text)), 160, '…');
        $filtered = $section === 'writing' && (request()->filled('q') || request()->filled('topic'));
        $indexable = app()->environment('production') && ! $filtered && (! $item || ($item->visible() && ! $item->sample));
        $root = self::links('home')['id'];
        $person = ['@type' => 'Person', '@id' => $root.'#author', 'name' => $brand];
        if ($portfolio['name'] && $portfolio['name'] !== $brand) {
            $person['alternateName'] = $portfolio['name'];
        }
        if (in_array($section, $portfolio['places']) && array_filter($portfolio['profiles'])) {
            $person['sameAs'] = array_values(array_filter($portfolio['profiles']));
        }
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => match ($section) {
                'home' => 'WebSite','read' => 'Article','about' => 'ProfilePage','writing','research' => 'CollectionPage',default => 'WebPage'
            },
            'name' => $title, 'description' => $description, 'url' => $canonical, 'inLanguage' => $item?->language($lang) ?? $lang,
        ];
        if ($section === 'about') {
            $schema['mainEntity'] = $person;
        } elseif ($section === 'home') {
            $schema['author'] = $person;
        } elseif ($item && $item->visible()) {
            $schema += ['headline' => $label, 'author' => $person + ['url' => self::links('about')[$lang]], 'mainEntityOfPage' => $canonical, 'datePublished' => $item->published_at->toAtomString(), 'dateModified' => max($item->updated_at, $item->published_at)->toAtomString()];
            if ($item->topic === 'research' && $item->link) {
                $schema['citation'] = $item->link;
            }
            if (str_contains((string) $item->cover, '/')) {
                $schema['image'] = rtrim(config('app.url'), '/').'/cover/'.$item->id;
            }
        }

        return compact('canonical', 'links', 'description', 'title', 'indexable', 'schema');
    }
}
