<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Admin\Access;
use App\Admin\Flags;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Switches parts of the app for everyone, only the team (to try them first) or nobody.
 * Each change goes into the audit log and applies at once.
 *
 * @property-read Schema $form
 */
final class FeatureFlags extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 50;

    protected static ?string $slug = 'feature-flags';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can(Access::FLAGS) ?? false;
    }

    public static function getNavigationLabel(): string
    {
        return __('Feature flags');
    }

    public function getTitle(): string
    {
        return __('Feature flags');
    }

    public function mount(): void
    {
        $this->form->fill(array_map(fn (string $feature): string => Flags::state($feature), array_combine(array_keys(Flags::features()), array_keys(Flags::features()))));
    }

    public function form(Schema $schema): Schema
    {
        $fields = [];
        foreach (Flags::features() as $feature => $about) {
            $fields[] = Radio::make($feature)
                ->label($about['name'])
                ->helperText($about['description'])
                ->options(Flags::states())
                ->inline()
                ->required();
        }

        return $schema
            ->components([Section::make()->description(__('A part that is off leaves the menu, and its pages answer "not found". "Team only" lets everyone with a role try it first.'))->schema($fields)])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label(__('Save'))->submit('save')])]),
        ]);
    }

    public function save(): void
    {
        abort_unless(self::canAccess(), 403);
        $data = $this->form->getState();
        foreach (array_keys(Flags::features()) as $feature) {
            if (is_string($data[$feature] ?? null)) {
                Flags::set($feature, $data[$feature]);
            }
        }
        Notification::make()->success()->title(__('Saved.'))->send();
    }
}
