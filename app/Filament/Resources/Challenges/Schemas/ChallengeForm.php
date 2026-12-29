<?php

namespace App\Filament\Resources\Challenges\Schemas;

use App\Models\Challenge;
use App\Support\NavigationMode;
use Closure;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ChallengeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Challenge Details')->schema([
                    TextInput::make('name')
                        ->required()
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state))),
                    TextInput::make('slug')
                        ->required()
                        ->unique(ignoreRecord: true),
                    TextInput::make('sku')
                        ->label('SKU')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->default(fn (): string => sprintf('CHAL-%05d', (Challenge::query()->max('id') ?? 0) + 1))
                        ->helperText('Auto-generated on create, but can be overridden.'),
                    Textarea::make('description')
                        ->rows(3)
                        ->columnSpanFull(),
                ])->columns(2),

                self::priceSection(),
                self::visibilitySection(),
                self::playRulesSection(),
            ]);
    }

    /**
     * Shared by the create and edit pages. A price of 0 in both currencies gives
     * the challenge away, so publishing like that has to be confirmed.
     */
    public static function priceSection(): Section
    {
        return Section::make('Price')
            ->description('0 in both means free: players start without paying and earn a sticker, not a medal.')
            ->schema([
                TextInput::make('price_usd')->required()->numeric()->minValue(0)->prefix('$')->live(onBlur: true),
                TextInput::make('price_myr')->required()->numeric()->minValue(0)->prefix('RM')->live(onBlur: true),
                Placeholder::make('free_note')
                    ->hiddenLabel()
                    ->content('Free: anyone with an account can play it, and finishers get the sticker only, no medal.')
                    ->visible(fn (Get $get) => self::isZero($get('price_usd')) && self::isZero($get('price_myr')))
                    ->columnSpanFull(),
                Placeholder::make('one_price_warning')
                    ->hiddenLabel()
                    ->content("Only one price is 0, so this challenge isn't free and won't unlock without payment. Set both to 0 to make it free.")
                    ->visible(fn (Get $get) => self::isZero($get('price_usd')) !== self::isZero($get('price_myr')))
                    ->columnSpanFull(),
                Checkbox::make('confirm_free')
                    ->label('Make this challenge free for everyone')
                    ->accepted()
                    ->validationMessages(['accepted' => 'Tick this box to publish a free challenge, or set a price.'])
                    ->dehydrated(false)
                    ->afterStateHydrated(fn (Checkbox $component, ?Challenge $record) => $component->state(
                        $record?->status === 'published' && $record->isFree(),
                    ))
                    ->visible(fn (Get $get) => $get('status') === 'published'
                        && self::isZero($get('price_usd'))
                        && self::isZero($get('price_myr')))
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    private static function isZero(mixed $price): bool
    {
        return is_numeric($price) && (float) $price === 0.0;
    }

    public static function visibilitySection(): Section
    {
        return Section::make('Who can see it')
            ->description('A challenge is public only when it is Published AND switched on. Otherwise only staff and players already enrolled can open it.')
            ->schema([
                Select::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'published' => 'Published',
                        'archived' => 'Archived',
                    ])
                    ->default('draft')
                    ->required()
                    ->selectablePlaceholder(false)
                    ->live()
                    // Only the act of publishing is checked, so an already published
                    // challenge can still be edited.
                    ->rule(static fn (?Challenge $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        if ($value === 'published' && $record?->status !== 'published' && ! $record?->puzzles()->exists()) {
                            $fail('Attach at least one puzzle before publishing. Save it as a draft for now.');
                        }
                    })
                    ->helperText('Draft: still being prepared. Published: ready for players. Archived: retired.'),
                Toggle::make('is_active')
                    ->label('Switched on')
                    ->default(true)
                    ->helperText('Turn off to hide a published challenge for a while.'),
            ])
            ->columns(2);
    }

    public static function playRulesSection(): Section
    {
        return Section::make('How players move through the puzzles')
            ->schema([
                Select::make('puzzle_navigation_mode')
                    ->label('Puzzle order')
                    ->options(collect(NavigationMode::cases())->mapWithKeys(fn (NavigationMode $m) => [$m->value => $m->label()]))
                    ->default(NavigationMode::Strict->value)
                    ->required()
                    ->selectablePlaceholder(false)
                    ->native(false)
                    ->live()
                    ->helperText(fn (Get $get) => self::navigationMode($get('puzzle_navigation_mode'))?->description())
                    ->columnSpanFull(),
                TextInput::make('skip_token_count')
                    ->label('Skips allowed')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(20)
                    ->nullable()
                    ->placeholder('3 (default)')
                    ->visible(fn (Get $get) => self::navigationMode($get('puzzle_navigation_mode'))?->allowsSkip() ?? false)
                    ->helperText('How many puzzles a player can put off and solve later. Leave empty for 3.'),
                TextInput::make('autosolve_threshold')
                    ->label('Wrong moves before "Show solution"')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(20)
                    ->nullable()
                    ->placeholder('3 (default)')
                    ->helperText('Applies to every puzzle order: after this many wrong moves the player may show the solution, and the puzzle counts as solved with help. Leave empty for 3.'),
            ])
            ->columns(2);
    }

    /**
     * The form holds the mode as its string value, or as the enum once cast.
     */
    private static function navigationMode(NavigationMode|string|null $mode): ?NavigationMode
    {
        return is_string($mode) ? NavigationMode::tryFrom($mode) : $mode;
    }
}
