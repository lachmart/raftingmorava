<?php

namespace App\Filament\Resources\WebPages\Pages;

use App\Filament\Resources\WebPages\WebPageResource;
use App\Filament\Web\ViewOnWebAction;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditWebPage extends EditRecord
{
    protected static string $resource = WebPageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewOnWebAction::make(),
            DeleteAction::make(),
        ];
    }
}
