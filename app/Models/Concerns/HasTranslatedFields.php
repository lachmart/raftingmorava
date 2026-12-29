<?php

namespace App\Models\Concerns;

// Translated fields are JSON columns {"cs": …, "en": …} cast to array. A missing or blank
// translation falls back to Czech (agreed for the EN website).
trait HasTranslatedFields
{
    public function translated(string $field, string $lang = 'cs'): mixed
    {
        $value = $this->getAttribute($field);

        if (! is_array($value)) {
            return $value;
        }

        $localized = $value[$lang] ?? null;

        // An emptied rich text editor saves "<p></p>", which counts as missing too.
        if (is_string($localized) && trim(str_replace(['&nbsp;', "\u{A0}"], ' ', strip_tags($localized, '<img>'))) === '') {
            $localized = null;
        }

        return filled($localized) ? $localized : ($value['cs'] ?? null);
    }
}
