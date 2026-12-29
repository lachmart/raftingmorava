<?php

namespace App\Filament\Pages;

use App\Filament\Web\PublishWebActions;
use App\Models\SiteSetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use UnitEnum;

// Website settings (contacts, social links, website URL, webhook) – Superadmin only.
class WebSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|UnitEnum|null $navigationGroup = 'Web';

    protected static ?int $navigationSort = 20;

    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return 'Nastavení webu';
    }

    public function getTitle(): string
    {
        return 'Nastavení webu';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('Superadmin') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill(SiteSetting::current()->only([
            'phones', 'email', 'inquiry_notify_email', 'address', 'company_id', 'socials',
            'web_url', 'allowed_origins', 'webhook_url', 'webhook_secret', 'webhook_token',
        ]));
    }

    protected function getHeaderActions(): array
    {
        return [PublishWebActions::check(), PublishWebActions::publish()];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Kontakty')
                    ->columns(2)
                    ->schema([
                        TextInput::make('email')->label('E-mail na webu')->email(),
                        TextInput::make('inquiry_notify_email')->label('E-mail pro nové poptávky')->email()
                            ->helperText('Sem systém pošle upozornění na poptávku z webu.'),
                        Textarea::make('address')->label('Adresa')->rows(3),
                        TextInput::make('company_id')->label('IČO'),
                        Repeater::make('phones')->label('Telefony')
                            ->schema([
                                TextInput::make('label')->label('Kdo / popis'),
                                TextInput::make('number')->label('Telefon')->tel()->required(),
                            ])
                            ->columns(2)->defaultItems(0)->addActionLabel('Přidat telefon')
                            ->columnSpanFull(),
                    ]),
                Section::make('Sociální sítě')
                    ->columns(3)
                    ->schema([
                        TextInput::make('socials.facebook')->label('Facebook')->url(),
                        TextInput::make('socials.instagram')->label('Instagram')->url(),
                        TextInput::make('socials.youtube')->label('YouTube')->url(),
                    ]),
                Section::make('Propojení s webem')
                    ->columns(2)
                    ->schema([
                        TextInput::make('web_url')->label('Adresa webu')->url()->placeholder('https://raftingmorava.cz'),
                        TagsInput::make('allowed_origins')->label('Další povolené adresy')->placeholder('https://…')
                            ->nestedRecursiveRules(['url'])
                            ->helperText('Např. náhled nového webu. Odtud půjde také posílat formulář.'),
                        TextInput::make('webhook_url')->label('Webhook – URL')->url()
                            ->helperText('Volá se tlačítkem „Publikovat web“ .'),
                        TextInput::make('webhook_secret')->label('Webhook – tajný klíč (podpis)')->password()->revealable(),
                        TextInput::make('webhook_token')->label('Webhook – token (Authorization: Bearer)')->password()->revealable()
                            ->helperText('Jen pokud ho cíl vyžaduje, např. GitHub.'),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Uložit')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        SiteSetting::current()->update($this->form->getState());
        SiteSetting::bumpContentVersion();

        Notification::make()->success()->title('Nastavení uloženo')->send();
    }
}
