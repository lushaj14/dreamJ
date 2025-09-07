<?php

namespace App\Filament\Resources;

use App\Domain\Auth\Models\User;
use App\Filament\Resources\UserResource\Pages;
use App\Models\AdminRole;
use App\Models\AuditLog;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationLabel = 'User Management';
    protected static ?string $navigationGroup = 'Admin';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('User Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(User::class, 'email', ignoreRecord: true),
                        Forms\Components\TextInput::make('password')
                            ->password()
                            ->required(fn (string $context): bool => $context === 'create')
                            ->minLength(8)
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? bcrypt($state) : null)
                            ->dehydrated(fn ($state) => filled($state)),
                    ])->columns(2),

                Forms\Components\Section::make('Profile & Preferences')
                    ->schema([
                        Forms\Components\Select::make('timezone')
                            ->options([
                                'Europe/Istanbul' => 'Europe/Istanbul (UTC+3)',
                                'UTC' => 'UTC',
                                'Europe/London' => 'Europe/London',
                                'America/New_York' => 'America/New_York',
                            ])
                            ->default('Europe/Istanbul'),
                        Forms\Components\Select::make('locale')
                            ->options([
                                'tr' => 'Turkish',
                                'en' => 'English',
                            ])
                            ->default('tr'),
                        Forms\Components\Select::make('subscription_status')
                            ->options([
                                'free' => 'Free',
                                'premium' => 'Premium',
                            ])
                            ->default('free'),
                    ])->columns(3),

                Forms\Components\Section::make('Admin Roles')
                    ->schema([
                        Forms\Components\CheckboxList::make('adminRoles')
                            ->relationship('adminRoles', 'name')
                            ->options(AdminRole::active()->pluck('name', 'id'))
                            ->descriptions(AdminRole::active()->pluck('description', 'id')->toArray())
                            ->columns(2),
                    ])->visible(fn () => auth()->user()->hasAdminPermission('roles.assign')),

                Forms\Components\Section::make('Account Status')
                    ->schema([
                        Forms\Components\DateTimePicker::make('banned_at')
                            ->label('Banned Until')
                            ->native(false),
                        Forms\Components\Textarea::make('ban_reason')
                            ->maxLength(500)
                            ->rows(3),
                        Forms\Components\Toggle::make('privacy_consents_given')
                            ->label('Privacy Consent Given'),
                        Forms\Components\Toggle::make('marketing_consents_given')
                            ->label('Marketing Consent Given'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                Tables\Columns\BadgeColumn::make('subscription_status')
                    ->colors([
                        'success' => 'premium',
                        'secondary' => 'free',
                    ])
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('adminRoles.name')
                    ->label('Admin Roles')
                    ->colors([
                        'danger' => 'Super Administrator',
                        'warning' => 'Administrator',
                        'primary' => 'Community Moderator',
                        'info' => 'Data Analyst',
                    ])
                    ->separator(', ')
                    ->wrap(),
                Tables\Columns\TextColumn::make('dreams_count')
                    ->label('Dreams')
                    ->counts('dreams')
                    ->sortable(),
                Tables\Columns\TextColumn::make('community_posts_count')
                    ->label('Posts')
                    ->counts('communityPosts')
                    ->sortable(),
                Tables\Columns\IconColumn::make('banned_at')
                    ->label('Banned')
                    ->boolean()
                    ->trueIcon('heroicon-o-x-circle')
                    ->falseIcon('heroicon-o-check-circle')
                    ->trueColor('danger')
                    ->falseColor('success'),
                Tables\Columns\TextColumn::make('last_active_at')
                    ->label('Last Active')
                    ->dateTime()
                    ->sortable()
                    ->since(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Registered')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('subscription_status')
                    ->options([
                        'free' => 'Free',
                        'premium' => 'Premium',
                    ]),
                SelectFilter::make('adminRoles')
                    ->relationship('adminRoles', 'name')
                    ->label('Admin Role'),
                Tables\Filters\Filter::make('banned')
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('banned_at'))
                    ->label('Banned Users'),
                Tables\Filters\Filter::make('active_today')
                    ->query(fn (Builder $query): Builder => $query->where('last_active_at', '>=', now()->subDay()))
                    ->label('Active Today'),
                TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('ban')
                    ->icon('heroicon-o-shield-exclamation')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->form([
                        Forms\Components\Textarea::make('reason')
                            ->label('Ban Reason')
                            ->required()
                            ->maxLength(500),
                        Forms\Components\TextInput::make('duration_days')
                            ->label('Duration (days)')
                            ->numeric()
                            ->hint('Leave empty for permanent ban'),
                    ])
                    ->action(function (User $record, array $data): void {
                        $banUntil = isset($data['duration_days']) 
                            ? now()->addDays($data['duration_days']) 
                            : null;

                        $record->update([
                            'banned_at' => now(),
                            'ban_reason' => $data['reason'],
                            'ban_until' => $banUntil,
                            'banned_by' => auth()->id(),
                        ]);

                        AuditLog::logUserAction('user_banned', $record, [
                            'reason' => $data['reason'],
                            'duration_days' => $data['duration_days'] ?? null,
                        ]);
                    })
                    ->visible(fn (User $record): bool => !$record->banned_at && auth()->user()->hasAdminPermission('users.ban')),
                Tables\Actions\Action::make('unban')
                    ->icon('heroicon-o-shield-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        $record->update([
                            'banned_at' => null,
                            'ban_reason' => null,
                            'ban_until' => null,
                            'banned_by' => null,
                        ]);

                        AuditLog::logUserAction('user_unbanned', $record);
                    })
                    ->visible(fn (User $record): bool => (bool) $record->banned_at && auth()->user()->hasAdminPermission('users.ban')),
                Tables\Actions\Action::make('export_data')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->url(fn (User $record): string => route('admin.users.export-data', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (): bool => auth()->user()->hasAdminPermission('compliance.export_data')),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn (): bool => auth()->user()->hasAdminPermission('users.delete')),
                    Tables\Actions\RestoreBulkAction::make()
                        ->visible(fn (): bool => auth()->user()->hasAdminPermission('users.create')),
                    Tables\Actions\ForceDeleteBulkAction::make()
                        ->visible(fn (): bool => auth()->user()->hasAdminPermission('compliance.delete_data')),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            // Add relations here if needed
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'view' => Pages\ViewUser::route('/{record}'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()->hasAdminPermission('users.view');
    }

    public static function canCreate(): bool
    {
        return auth()->user()->hasAdminPermission('users.create');
    }

    public static function canView($record): bool
    {
        return auth()->user()->hasAdminPermission('users.view');
    }

    public static function canEdit($record): bool
    {
        return auth()->user()->hasAdminPermission('users.edit');
    }

    public static function canDelete($record): bool
    {
        return auth()->user()->hasAdminPermission('users.delete') && !$record->isSuperAdmin();
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()->hasAdminPermission('users.delete');
    }

    public static function canForceDelete($record): bool
    {
        return auth()->user()->hasAdminPermission('compliance.delete_data') && !$record->isSuperAdmin();
    }

    public static function canForceDeleteAny(): bool
    {
        return auth()->user()->hasAdminPermission('compliance.delete_data');
    }

    public static function canRestore($record): bool
    {
        return auth()->user()->hasAdminPermission('users.create');
    }

    public static function canRestoreAny(): bool
    {
        return auth()->user()->hasAdminPermission('users.create');
    }
}