<?php

namespace App\Filament\Web;

use App\Models\SiteSetting;
use App\Support\Web\WebPublisher;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use RuntimeException;

// Header actions of the website pages: publish the content and check that the website finished.
final class PublishWebActions
{
    public static function publish(): Action
    {
        return Action::make('publishWeb')
            ->label('Publikovat web')
            ->icon('heroicon-o-rocket-launch')
            ->color('success')
            ->badge(fn () => SiteSetting::current()->hasUnpublishedChanges() ? 'neodeslané změny' : null)
            ->visible(fn () => (auth()->user()?->hasRole('Superadmin') ?? false) && filled(SiteSetting::current()->webhook_url))
            ->requiresConfirmation()
            ->modalDescription('Web se sestaví znovu z aktuálního obsahu.')
            ->action(function () {
                try {
                    WebPublisher::publish();
                } catch (RuntimeException $e) {
                    Notification::make()->danger()->title('Web se nepodařilo publikovat')->body($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Požadavek přijat')
                    ->body('Web se teď sestavuje. Dokončení ověříš v Nastavení webu tlačítkem „Ověřit stav webu“.')->send();
            });
    }

    public static function check(): Action
    {
        return Action::make('checkWeb')
            ->label('Ověřit stav webu')
            ->icon('heroicon-o-arrow-path')
            ->color('gray')
            ->visible(fn () => filled(SiteSetting::current()->web_url))
            ->action(function () {
                $settings = SiteSetting::current();
                $live = WebPublisher::liveVersion();

                $note = match (true) {
                    $live === null => Notification::make()->warning()->title('Stav webu nejde zjistit')->body('Web nevrátil soubor /version.json.'),
                    $live < $settings->published_version => Notification::make()->warning()->title('Publikace ještě není hotová')
                        ->body("Web běží na verzi {$live}, odeslaná je {$settings->published_version}. Zkus to za chvíli, případně publikuj znovu."),
                    $settings->hasUnpublishedChanges() => Notification::make()->info()->title('Poslední publikace je hotová')
                        ->body('Od té doby ale přibyly změny, které na webu ještě nejsou.'),
                    default => Notification::make()->success()->title('Web je aktuální'),
                };
                $note->send();
            });
    }
}
