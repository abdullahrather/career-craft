<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProductUpdates;

use App\Admin\Access;
use App\Filament\Resources\ProductUpdates\Pages\CreateProductUpdate;
use App\Filament\Resources\ProductUpdates\Pages\EditProductUpdate;
use App\Filament\Resources\ProductUpdates\Pages\ListProductUpdates;
use App\Models\ProductUpdate;
use App\Support\Content;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/** The updates page: what changed in CareerCraft, each entry in one language, shown from its date on. */
final class ProductUpdateResource extends Resource
{
    protected static ?string $model = ProductUpdate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?int $navigationSort = 18;

    protected static ?string $recordTitleAttribute = 'title';

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('update');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Updates');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can(Access::CONTENT) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->columnSpanFull()->schema([
                TextInput::make('title')->label(__('Title'))->required()->maxLength(150)->columnSpanFull(),
                Select::make('locale')->label(__('Language'))->options(Content::locales())->default('en')->required()->selectablePlaceholder(false),
                DatePicker::make('published_on')->label(__('Published on'))->native(false)->displayFormat('j M Y')
                    ->helperText(__('Shown from this day on. Leave it empty to keep a draft.')),
                MarkdownEditor::make('body')->label(__('Text'))->required()->columnSpanFull()
                    ->disableToolbarButtons(['attachFiles']),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_on', 'desc')
            ->columns([
                TextColumn::make('title')->label(__('Title'))->searchable()->wrap(),
                TextColumn::make('locale')->label(__('Language'))->formatStateUsing(fn (string $state): string => Content::locales()[$state] ?? $state),
                TextColumn::make('published_on')->label(__('Published on'))->date('j M Y')->placeholder(__('Draft'))->sortable(),
            ])
            ->filters([
                SelectFilter::make('locale')->label(__('Language'))->options(Content::locales()),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProductUpdates::route('/'),
            'create' => CreateProductUpdate::route('/create'),
            'edit' => EditProductUpdate::route('/{record}/edit'),
        ];
    }
}
