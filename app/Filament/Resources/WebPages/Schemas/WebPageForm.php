<?php

namespace App\Filament\Resources\WebPages\Schemas;

use App\Filament\Web\WebFields;
use App\Models\WebPage;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class WebPageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Toggle::make('published')->label('Publikovat na webu')->inline(false),
                WebFields::translatedTabs(fn (string $lang) => [
                    ...WebFields::titleWithSlug(WebPage::class, $lang),
                    WebFields::richText('body', $lang, 'Text'),
                    ...WebFields::seo($lang),
                ]),
            ]);
    }
}
