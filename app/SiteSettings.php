<?php

namespace App;

use App\Models\Entry;
use Illuminate\Support\Facades\DB;

class SiteSettings
{
    public const SLOTS = ['Avatar situs', 'Karakter', 'Buku', 'Controller', 'Komputer', 'Kaset', 'Kopi', 'Sampul game', 'Sampul teknologi', 'Sampul musik', 'Halaman Tentang', 'Halaman Kini', 'Sampul AI', 'Sampul kaset', 'Sampul film', 'Rak 1', 'Rak 2', 'Rak 3', 'Rak 4', 'Meja digital', 'Panorama kota', 'Buku riset', 'Tulisan · hasil kosong', 'Riset · pengantar', 'Kini · rak 1', 'Kini · rak 2', 'Kini · rak 3', 'Kini · rak 4', 'Tentang · meja', 'Tulisan · kartu tanpa gambar', 'Baca juga · kartu tanpa gambar'];

    public const PAGE_ART = [22 => 4, 23 => 21, 24 => 15, 25 => 16, 26 => 17, 27 => 18, 28 => 19];

    public const PROFILES = ['scholar' => 'Google Scholar', 'garuda' => 'GARUDA', 'sinta' => 'SINTA', 'orcid' => 'ORCID', 'scopus' => 'Scopus'];

    public const AREAS = ['portfolio' => 'Portofolio akademik', 'music' => 'Musik situs', 'identity' => 'Identitas', 'menu' => 'Navigasi & footer', 'art' => 'Pixel art', 'sections' => 'Beranda', 'shelf' => 'Rak saya', 'focus' => 'Sorotan riset', 'desk' => 'Meja digital', 'words' => 'Label beranda', 'topics' => 'Kategori', 'copy' => 'Teks antarmuka'];

    public const LINKS = ['home' => 'Beranda', 'writing' => 'Tulisan', 'research' => 'Riset', 'now' => 'Kini', 'about' => 'Tentang'];

    public const EFFECTS = ['original' => 'Gerak bawaan', 'float' => 'Melayang', 'swing' => 'Berayun', 'bounce' => 'Melompat', 'still' => 'Diam'];

    public const BLOCKS = ['hero' => 'Sapaan', 'feature' => 'Tulisan pilihan', 'latest' => 'Tulisan terbaru', 'interests' => 'Minat', 'shelf' => 'Rak saya', 'notes' => 'Catatan singkat', 'research' => 'Sorotan riset', 'desk' => 'Meja digital'];

    public array $icons;

    private array $saved = [];

    public array $defaults;

    public function __construct()
    {
        $rows = DB::table('site_settings')->whereIn('id', DB::table('site_settings')->selectRaw('MAX(id)')->groupBy('area'))->get();
        foreach ($rows as $row) {
            $this->saved[$row->area] = json_decode($row->payload, true);
        }
        $this->defaults = ['identity' => ['brand', 'accent', 'description', 'copyright', 'admin'], 'menu' => ['writing', 'research', 'now', 'about'], 'sections' => ['line12', 'line13', 'line16', 'line17', 'line31', 'line32'], 'topics' => Entry::TOPICS];
        $labels = config('labels');
        foreach (['identity', 'menu', 'sections'] as $group) {
            $this->defaults[$group] = array_intersect_key($labels, array_flip($this->defaults[$group]));
            $labels = array_diff_key($labels, $this->defaults[$group]);
        }
        $this->defaults['copy'] = $labels;
        $this->defaults['identity']['adminLink'] = 1;
        $this->defaults['portfolio'] = ['name' => null, 'affiliation' => [null, null], 'title' => ['Profil akademik', 'Academic profiles'], 'profiles' => array_fill_keys(array_keys(self::PROFILES), null), 'places' => ['home', 'research', 'about'], 'mode' => 'latest', 'selected' => []];
        $this->defaults['music'] = ['track' => null, 'title' => '', 'enabled' => 1, 'autoplay' => 1, 'loop' => 1, 'volume' => 25];
        $this->defaults['sections']['transition'] = 'rise';
        $this->defaults['menu'] += ['hidden' => [], 'links' => [], 'order' => ['writing' => 1, 'research' => 2, 'now' => 3, 'about' => 4]];
        $this->defaults['sections'] += ['hidden' => [], 'limit' => 3, 'notes' => 3, 'primary' => 'writing', 'secondary' => 'random', 'animation' => 1];
        $home = json_decode(file_get_contents(resource_path('home.json')), true, 512, JSON_THROW_ON_ERROR);
        $this->icons = $home['icons'];
        unset($home['icons']);
        $this->defaults += $home;
        $this->defaults['sections'] += ['featured' => null, 'positions' => array_combine(array_keys(self::BLOCKS), range(1, count(self::BLOCKS))), 'omit' => []];
        foreach (['desk', 'focus', 'shelf'] as $group) {
            $this->defaults[$group]['omit'] = [];
        }
        $targets = ['', 'about', 'research', 'writing?topic=game', 'writing?topic=tech', 'writing?topic=music', 'writing?topic=notes'];
        $names = [['Avatar', 'Avatar'], ['Tentang', 'About'], ['Riset', 'Research'], ['Game', 'Gaming'], ['Teknologi', 'Tech'], ['Musik', 'Music'], ['Catatan', 'Notes'], ['Game', 'Gaming'], ['Teknologi', 'Technology'], ['Musik', 'Music'], ['Profil', 'Profile'], ['Kini', 'Now']];
        foreach (self::SLOTS as $i => $name) {
            $this->defaults['art'.$i] = ['asset' => null, 'show' => 1, 'effect' => 'original', 'target' => $targets[$i] ?? 'home', 'label' => $names[$i] ?? [$name, ['AI cover', 'Cassette cover', 'Film cover', 'Shelf 1', 'Shelf 2', 'Shelf 3', 'Shelf 4', 'Digital desk', 'City skyline', 'Research book', 'Empty results', 'Research', 'Shelf 1', 'Shelf 2', 'Shelf 3', 'Shelf 4', 'Digital desk', 'Writing fallback', 'Related article fallback'][$i - 12]]];
        }

        foreach (config('pages') as $key => $schema) {
            $blocks = array_keys($schema['blocks']);
            $defaults = ['positions' => array_combine($blocks, range(1, count($blocks))), 'hidden' => [], 'omit' => [], 'overrides' => []];
            if (isset($schema['limit'])) {
                $defaults['limit'] = $schema['limit'];
            }
            if (isset($schema['module'])) {
                $defaults['module'] = null;
            }
            if ($key === 'research') {
                $defaults['mode'] = 'empty';
            }
            if ($key === 'read') {
                $defaults['mode'] = 'latest';
            }
            if ($key === 'about') {
                $defaults += ['primary' => 'writing', 'secondary' => 'research'];
            }
            $this->defaults['page-'.$key] = $defaults;
        }
    }

    public function pageSettings(string $section): array
    {
        $data = $this->get('page-'.$section);
        if (empty($this->saved['page-'.$section])) {
            $shared = $this->get('sections');
            $data['hidden'] = array_values(array_intersect($shared['hidden'], ['header', 'footer', 'night', 'secret', ...array_keys(config('pages.'.$section.'.blocks'))]));
            if ($section === 'about') {
                $data['omit'] = $shared['omit'];
            }
            if ($section === 'now') {
                $data['limit'] = $shared['notes'];
            }
        }

        return $data;
    }

    public function get(string $area): array
    {
        if (str_starts_with($area, 'art') && isset(self::PAGE_ART[(int) substr($area, 3)]) && empty($this->saved[$area])) {
            return $this->get('art'.self::PAGE_ART[(int) substr($area, 3)]);
        }

        return ($this->saved[$area] ?? []) + $this->defaults[$area];
    }

    public function labels(): array
    {
        return $this->get('identity') + $this->get('menu') + $this->get('sections') + $this->get('copy');
    }

    public function targets(): array
    {
        $links = self::LINKS;
        foreach ($this->get('topics') as $key => $label) {
            $links['writing?topic='.$key] = 'Tulisan · '.$label[0];
        }

        return $links;
    }

    public function tracks(): array
    {
        $tracks = [];
        foreach (DB::table('site_settings')->where('area', 'music')->latest('id')->pluck('payload') as $payload) {
            $song = json_decode($payload, true);
            if (! empty($song['track'])) {
                $tracks[$song['track']] ??= $song['title'];
            }
        }

        return $tracks;
    }

    public function active(int $id): bool
    {
        foreach (self::SLOTS as $i => $name) {
            $slot = $this->get('art'.$i);
            if ($slot['show'] && (int) $slot['asset'] === $id) {
                return true;
            }
        }

        return false;
    }
}
