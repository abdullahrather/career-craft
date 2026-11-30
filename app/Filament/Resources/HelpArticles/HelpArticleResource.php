<?php

declare(strict_types=1);

namespace App\Filament\Resources\HelpArticles;

use App\Admin\Access;
use App\Filament\Resources\HelpArticles\Pages\CreateHelpArticle;
use App\Filament\Resources\HelpArticles\Pages\EditHelpArticle;
use App\Filament\Resources\HelpArticles\Pages\ListHelpArticles;
use App\Models\HelpArticle;
use App\Support\Content;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Unique;

/** The help center's articles, each in one language, written in Markdown and shown once published. */
final class HelpArticleResource extends Resource
{
    protected static ?string $model = HelpArticle::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?int $navigationSort = 17;

    protected static ?string $recordTitleAttribute = 'title';

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('help article');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Help center');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can(Access::CONTENT) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->columnSpanFull()->schema([
                TextInput::make('title')->label(__('Title'))->required()->maxLength(150)
                    ->live(onBlur: true)
                    // A new article's address follows its title until it is set by hand.
                    ->afterStateUpdated(fn (Get $get, Set $set, ?string $state) => filled($get('slug')) ? null : $set('slug', Str::slug((string) $state))),
                TextInput::make('slug')->label(__('Address'))->prefix('/help/')->required()->maxLength(160)
                    ->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')
                    ->helperText(__('Lowercase letters, digits and dashes.'))
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('locale', is_string($get('locale')) ? $get('locale') : 'en')),
                Select::make('locale')->label(__('Language'))->options(Content::locales())->default('en')->required()->selectablePlaceholder(false),
                Toggle::make('published')->label(__('Published'))->helperText(__('Visitors see the article once it is published.'))->inline(false),
                MarkdownEditor::make('body')->label(__('Text'))->required()->columnSpanFull()
                    ->disableToolbarButtons(['attachFiles']),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('title')
            ->columns([
                TextColumn::make('title')->label(__('Title'))->searchable()->sortable()->wrap(),
                TextColumn::make('locale')->label(__('Language'))->formatStateUsing(fn (string $state): string => Content::locales()[$state] ?? $state),
                IconColumn::make('published')->label(__('Published'))->boolean(),
                TextColumn::make('updated_at')->label(__('Updated'))->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('locale')->label(__('Language'))->options(Content::locales()),
            ])
            ->recordActions([
                Action::make('open')->label(__('Open'))->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->url(fn (HelpArticle $record): string => route('help.show', ['slug' => $record->slug]), shouldOpenInNewTab: true)
                    ->visible(fn (HelpArticle $record): bool => $record->published),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHelpArticles::route('/'),
            'create' => CreateHelpArticle::route('/create'),
            'edit' => EditHelpArticle::route('/{record}/edit'),
        ];
    }
}
