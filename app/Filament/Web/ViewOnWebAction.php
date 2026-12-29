<?php

namespace App\Filament\Web;

use App\Support\Web\WebPath;
use Filament\Actions\Action;
use Illuminate\Database\Eloquent\Model;

// Header action on edit pages: opens the record on the website (only when it's public
// and the website URL is set in Nastavení webu).
final class ViewOnWebAction
{
    public static function make(): Action
    {
        return Action::make('viewOnWeb')
            ->label('Zobrazit na webu')
            ->icon('heroicon-o-arrow-top-right-on-square')
            ->color('gray')
            ->url(fn (Model $record) => WebPath::url(WebPath::for($record)))
            ->openUrlInNewTab()
            ->visible(fn (Model $record) => WebPath::isPublic($record) && WebPath::url(WebPath::for($record)) !== null);
    }
}
