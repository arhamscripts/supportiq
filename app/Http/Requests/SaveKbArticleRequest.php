<?php

namespace App\Http\Requests;

use App\Models\KbArticle;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Create or edit a KB article (FR-50). Staff may save; `publish` (save and
 * publish in one step) is for admins only (PRD §11).
 */
class SaveKbArticleRequest extends FormRequest
{
    public const MAX_TAGS = 10;

    public function authorize(): bool
    {
        $article = $this->route('article');
        $user = $this->user();

        $canSave = $article instanceof KbArticle
            ? $user->can('update', $article)
            : $user->can('create', KbArticle::class);

        return $canSave && (! $this->wantsToPublish() || $user->can('publish', $article instanceof KbArticle ? $article : KbArticle::class));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'body' => ['required', 'string', 'min:20', 'max:50000'],
            'tags' => ['array', 'max:'.self::MAX_TAGS],
            'tags.*' => ['string', 'max:30'],
            'publish' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tags.max' => 'An article can have at most '.self::MAX_TAGS.' tags.',
            'tags.*.max' => 'Each tag can be at most 30 characters.',
        ];
    }

    public function wantsToPublish(): bool
    {
        return $this->boolean('publish');
    }

    /**
     * Tags are trimmed, lower-cased and de-duplicated, so "Billing" and
     * "billing " are the same tag.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => is_string($this->title) ? trim($this->title) : $this->title,
            'tags' => is_array($this->tags)
                ? collect($this->tags)
                    ->map(fn ($tag) => is_string($tag) ? mb_strtolower(trim($tag)) : $tag)
                    ->filter(fn ($tag) => $tag !== '' && $tag !== null)
                    ->unique()
                    ->values()
                    ->all()
                : ($this->tags ?? []),
        ]);
    }

    /**
     * @return array{title: string, category_id: int, body: string, tags: list<string>}
     */
    public function articleData(): array
    {
        return [
            'title' => $this->validated('title'),
            'category_id' => (int) $this->validated('category_id'),
            'body' => $this->validated('body'),
            'tags' => $this->validated('tags', []),
        ];
    }
}
