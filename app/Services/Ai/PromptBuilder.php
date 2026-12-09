<?php

namespace App\Services\Ai;

use InvalidArgumentException;

/**
 * Fills the prompt templates in resources/prompts (PRD §6.1). Templates use
 * {{ name }} placeholders. Values are inserted as-is (no HTML escaping), and
 * a missing value is an error rather than an empty gap in the prompt.
 */
class PromptBuilder
{
    /**
     * @param  array<string, string|int>  $values
     */
    public function render(string $template, array $values = []): string
    {
        $path = resource_path("prompts/{$template}.md");

        if (! is_file($path)) {
            throw new InvalidArgumentException("Prompt template [{$template}] does not exist.");
        }

        $text = preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', function (array $match) use ($template, $values) {
            if (! array_key_exists($match[1], $values)) {
                throw new InvalidArgumentException("Prompt template [{$template}] needs a value for [{$match[1]}].");
            }

            return (string) $values[$match[1]];
        }, (string) file_get_contents($path));

        return trim((string) $text);
    }

    /**
     * Wraps user-written text as quoted data (§6.4, prompt-injection
     * defence). A closing tag inside the text can't end the block early.
     */
    public function quote(string $tag, string $text): string
    {
        $text = str_ireplace(["<{$tag}>", "</{$tag}>"], ["<\u{200B}{$tag}>", "</\u{200B}{$tag}>"], $text);

        return "<{$tag}>\n".trim($text)."\n</{$tag}>";
    }
}
