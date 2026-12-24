<?php

namespace App;

use DOMDocument;
use DOMNode;
use Illuminate\Support\Str;

class ArticleContent
{
    public const PREFIX = '<!--studio-rich-v1-->';

    public static function render(?string $body): string
    {
        if (! str_starts_with($body ?? '', self::PREFIX)) {
            return Str::markdown($body ?? '', ['html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 30]);
        }
        $doc = new DOMDocument;
        $doc->loadHTML('<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>'.substr($body, strlen(self::PREFIX)).'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        return self::children($doc->getElementsByTagName('body')->item(0));
    }

    public static function plain(?string $body): string
    {
        return trim(html_entity_decode(strip_tags(str_replace('<', ' <', self::render($body))), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private static function valid(string $url): bool
    {
        return str_starts_with($url, 'https://') && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    private static function media(DOMNode $node): string
    {
        $kind = $node->getAttribute('data-kind');
        $src = $node->getAttribute('data-src');
        $caption = e($node->getAttribute('data-caption'));
        $alt = e($node->getAttribute('data-alt'));
        $size = in_array($node->getAttribute('data-size'), ['small', 'medium', 'wide']) ? $node->getAttribute('data-size') : 'wide';
        if ($kind === 'image' || $kind === 'video') {
            $types = $kind === 'image' ? 'png|jpg|jpeg|webp' : 'mp4|webm';
            if (! self::valid($src) && ! preg_match('~^/article-media/(?:(?:covers|illustrations)/)?[a-zA-Z0-9]{40}\.('.$types.')$~D', $src)) {
                return '';
            }
            $media = $kind === 'image' ? '<img src="'.e($src).'" alt="'.$alt.'" loading="lazy">' : '<video controls playsinline preload="metadata" src="'.e($src).'"></video>';
        } elseif ($kind === 'youtube' && preg_match('/^[\w-]{11}$/D', $src)) {
            $media = '<iframe title="YouTube" loading="lazy" allowfullscreen src="https://www.youtube-nocookie.com/embed/'.$src.'"></iframe>';
        } elseif ($kind === 'vimeo' && preg_match('/^[0-9]{4,15}$/D', $src)) {
            $media = '<iframe title="Vimeo" loading="lazy" allowfullscreen src="https://player.vimeo.com/video/'.$src.'"></iframe>';
        } else {
            return '';
        }

        return '<figure data-kind="'.$kind.'" data-src="'.e($src).'" data-size="'.$size.'" data-alt="'.$alt.'" data-caption="'.$caption.'">'.$media.($caption !== '' ? '<figcaption>'.$caption.'</figcaption>' : '').'</figure>';
    }

    private static function children(?DOMNode $root, int $depth = 0): string
    {
        $html = '';
        if (! $root || $depth > 40) {
            return '';
        }
        foreach ($root->childNodes as $node) {
            if ($node->nodeType === XML_TEXT_NODE) {
                $html .= e($node->nodeValue);

                continue;
            }
            if ($node->nodeType !== XML_ELEMENT_NODE) {
                continue;
            }
            $tag = $node->nodeName;
            if ($tag === 'figure') {
                $html .= self::media($node);

                continue;
            }
            if ($tag === 'br' || $tag === 'hr') {
                $html .= '<'.$tag.'>';

                continue;
            }
            if ($tag === 'img') {
                $src = $node->getAttribute('src');
                if (self::valid($src)) {
                    $html .= '<img src="'.e($src).'" alt="'.e($node->getAttribute('alt')).'">';
                }

                continue;
            }
            if (! in_array($tag, ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'strong', 'em', 's', 'u', 'code', 'pre', 'ol', 'ul', 'li', 'a', 'b', 'i'])) {
                continue;
            }
            $inside = self::children($node, $depth + 1);
            $attr = '';
            if ($tag === 'a') {
                $url = $node->getAttribute('href');
                if (! (preg_match('~^https?://~i', $url) && filter_var($url, FILTER_VALIDATE_URL)) && ! preg_match('~^/(?!/)[a-z0-9_?&=./#%-]*$~iD', $url) && ! (str_starts_with($url, 'mailto:') && filter_var(substr($url, 7), FILTER_VALIDATE_EMAIL))) {
                    $html .= $inside;

                    continue;
                }
                $attr = ' href="'.e($url).'" rel="noopener noreferrer"'.($node->getAttribute('target') === '_blank' ? ' target="_blank"' : '');
            } elseif (preg_match('/^text-align:\s*(left|center|right|justify);?$/D', $node->getAttribute('style'), $match)) {
                $attr = ' style="text-align: '.$match[1].'"';
            }
            $html .= '<'.$tag.$attr.'>'.$inside.'</'.$tag.'>';
        }

        return $html;
    }
}
