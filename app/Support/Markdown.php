<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * KB article bodies are Markdown (PRD §10 page 12). The editor preview and
 * the help centre both render through here, so what authors see is what
 * customers get.
 */
final class Markdown
{
    /**
     * GitHub-flavoured Markdown to HTML. Raw HTML is stripped and javascript:
     * style links are dropped, so article bodies can't inject scripts.
     */
    public static function toHtml(string $markdown): string
    {
        return (string) Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);
    }

    /**
     * Plain-text summary for article cards.
     */
    public static function excerpt(string $markdown, int $length = 160): string
    {
        $text = html_entity_decode(strip_tags(self::toHtml($markdown)), ENT_QUOTES | ENT_HTML5);

        return Str::limit(trim((string) preg_replace('/\s+/u', ' ', $text)), $length);
    }
}
