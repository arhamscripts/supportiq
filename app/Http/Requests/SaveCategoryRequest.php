<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Create or rename a category. The slug is derived from the name, so it
 * must be unique too (e.g. "Billing!" and "Billing" would collide).
 */
class SaveCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $category = $this->route('category');

        return $category instanceof Category
            ? $this->user()->can('update', $category)
            : $this->user()->can('create', Category::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $category = $this->route('category');
        $ignore = $category instanceof Category ? $category->id : null;

        return [
            'name' => ['required', 'string', 'min:2', 'max:50', Rule::unique('categories', 'name')->ignore($ignore)],
            'description' => ['nullable', 'string', 'max:255'],
            // Only checked on create; an existing category keeps its slug.
            'slug' => $ignore === null ? ['required', 'string', Rule::unique('categories', 'slug')] : [],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'slug.required' => 'The name must contain letters or numbers.',
            'slug.unique' => 'A category with a very similar name already exists.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $name = is_string($this->name) ? trim($this->name) : $this->name;

        $this->merge([
            'name' => $name,
            'description' => is_string($this->description) && trim($this->description) !== '' ? trim($this->description) : null,
            'slug' => is_string($name) ? Str::slug($name) : null,
        ]);
    }

    /**
     * @return array{name: string, description: string|null}
     */
    public function categoryData(): array
    {
        return [
            'name' => $this->validated('name'),
            'description' => $this->validated('description'),
        ];
    }
}
