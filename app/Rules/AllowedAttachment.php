<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * NFR-04: the file name extension must be allowed, and the file's contents
 * must match that extension (a script renamed to .png is rejected).
 */
class AllowedAttachment implements ValidationRule
{
    /**
     * @param  array<string, list<string>>  $types  extension => accepted MIME types
     */
    public function __construct(private array $types) {}

    public static function fromConfig(): self
    {
        return new self(config('supportiq.attachments.types'));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('The :attribute failed to upload.');

            return;
        }

        $extension = strtolower($value->getClientOriginalExtension());
        $allowed = implode(', ', array_keys($this->types));

        if (! array_key_exists($extension, $this->types)) {
            $fail("The :attribute must be one of these file types: {$allowed}.");

            return;
        }

        if (! in_array($value->getMimeType(), $this->types[$extension], true)) {
            $fail("The :attribute does not look like a .{$extension} file.");
        }
    }
}
