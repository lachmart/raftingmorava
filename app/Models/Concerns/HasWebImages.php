<?php

namespace App\Models\Concerns;

use App\Support\Web\ImageMeta;
use Illuminate\Database\Eloquent\Model;

// Fills in image dimensions (and drops empty entries) before saving.
trait HasWebImages
{
    /** @return array<string, 'single'|'list'> image field => kind */
    abstract protected static function webImageFields(): array;

    protected static function bootHasWebImages(): void
    {
        static::saving(function (Model $model) {
            foreach (static::webImageFields() as $field => $kind) {
                if (! $model->isDirty($field)) {
                    continue;
                }

                $value = $model->getAttribute($field);
                $model->setAttribute($field, $kind === 'list' ? ImageMeta::fillMany($value) : ImageMeta::fill($value));
            }
        });
    }
}
