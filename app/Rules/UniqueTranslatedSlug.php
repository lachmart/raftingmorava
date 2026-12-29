<?php

namespace App\Rules;

use App\Models\Category;
use App\Models\WebPage;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

// A slug stored in a translated JSON column must be unique within its language.
final class UniqueTranslatedSlug implements ValidationRule
{
    public function __construct(
        private readonly string $modelClass,
        private readonly string $lang,
        private readonly ?Model $ignore = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (blank($value)) {
            return;
        }

        $taken = $this->modelClass::query()
            ->where("slug->{$this->lang}", $value)
            ->when($this->ignore?->exists, fn ($q) => $q->whereKeyNot($this->ignore->getKey()))
            ->exists();

        // Categories and static pages share the same URL space (/{slug}/).
        $sibling = match ($this->modelClass) {
            Category::class => WebPage::class,
            WebPage::class => Category::class,
            default => null,
        };
        $taken = $taken || ($sibling && $sibling::query()->where("slug->{$this->lang}", $value)->exists());

        if ($taken) {
            $fail('Tuto adresu (slug) už používá jiný záznam.');
        }
    }
}
