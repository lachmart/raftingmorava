<?php

namespace App\Filament\Resources\News\Schemas;

use App\Filament\Web\WebFields;
use App\Models\News;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class NewsForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                WebFields::translatedTabs(fn (string $lang) => [
                    ...WebFields::titleWithSlug(News::class, $lang),
                    Textarea::make("perex.{$lang}")->label('Perex')->rows(2)->maxLength(300),
                    WebFields::richText('body', $lang, 'Text'),
                    ...WebFields::seo($lang),
                ]),
                DateTimePicker::make('published_at')->label('Publikovat od')->seconds(false)->timezone('Europe/Prague')
                    ->helperText('Prázdné = koncept (na webu se nezobrazí).'),
                TextInput::make('old_url')->label('Původní adresa na starém webu')
                    ->placeholder('/co-je-to-raft/')
                    ->helperText('Pro přesměrování ze starého blogu.'),
                WebFields::image('cover', 'news', 'Úvodní fotka'),
            ]);
    }
}
