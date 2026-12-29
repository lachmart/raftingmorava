<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Filament\Web\WebFields;
use App\Models\Category;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                WebFields::translatedTabs(fn (string $lang) => [
                    ...WebFields::titleWithSlug(Category::class, $lang, 'name'),
                    WebFields::richText('intro', $lang, 'Úvodní text'),
                    ...WebFields::seo($lang),
                ]),
                WebFields::image('cover', 'categories', 'Úvodní fotka'),
            ]);
    }
}
