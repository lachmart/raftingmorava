<?php

namespace App\Filament\Resources\WebPages\Pages;

use App\Filament\Resources\WebPages\WebPageResource;
use App\Filament\Web\PublishWebActions;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListWebPages extends ListRecords
{
    protected static string $resource = WebPageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PublishWebActions::publish(),
            CreateAction::make(),
        ];
    }
}
