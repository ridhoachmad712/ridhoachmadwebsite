<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Entry extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['published_at' => 'datetime'];

    public const TOPICS = ['game' => ['Game', 'Gaming'], 'tech' => ['Teknologi & AI', 'Technology & AI'], 'music' => ['Musik', 'Music'], 'film' => ['Film', 'Film'], 'marketing' => ['Pemasaran', 'Marketing'], 'notes' => ['Catatan', 'Notes'], 'research' => ['Riset', 'Research'], 'other' => ['Lainnya', 'Other']];

    public function language(string $lang): ?string
    {
        $other = $lang === 'en' ? 'id' : 'en';
        if (filled($this->{'title_'.$lang}) && filled($this->{'body_'.$lang})) {
            return $lang;
        }
        if (filled($this->{'title_'.$other}) && filled($this->{'body_'.$other})) {
            return $other;
        }

        return filled($this->{'title_'.$lang}) ? $lang : $other;
    }

    public function title(string $lang): ?string
    {
        return $this->{'title_'.$this->language($lang)};
    }

    public function body(string $lang): ?string
    {
        return $this->{'body_'.$this->language($lang)};
    }

    public function visible(): bool
    {
        return $this->published_at && ! $this->published_at->isFuture();
    }

    public function statusLabel(): string
    {
        return ! $this->published_at ? 'Draf' : ($this->visible() ? 'Terbit' : 'Terjadwal');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('published_at', '<=', now())->where('topic', '!=', 'page')->orderByDesc('published_at')->orderByDesc('id');
    }
}
