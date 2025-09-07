<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->visible(fn (): bool => auth()->user()->hasAdminPermission('users.edit')),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('User Information')
                    ->schema([
                        Infolists\Components\TextEntry::make('name'),
                        Infolists\Components\TextEntry::make('email')
                            ->copyable(),
                        Infolists\Components\TextEntry::make('subscription_status')
                            ->badge()
                            ->color(fn (string $state): string => match ($state) {
                                'premium' => 'success',
                                'free' => 'secondary',
                                default => 'gray',
                            }),
                        Infolists\Components\TextEntry::make('adminRoles.name')
                            ->label('Admin Roles')
                            ->listWithLineBreaks()
                            ->limitList(3)
                            ->expandableLimitedList(),
                    ])
                    ->columns(2),

                Infolists\Components\Section::make('Account Details')
                    ->schema([
                        Infolists\Components\TextEntry::make('timezone'),
                        Infolists\Components\TextEntry::make('locale'),
                        Infolists\Components\IconEntry::make('privacy_consents_given')
                            ->boolean(),
                        Infolists\Components\IconEntry::make('marketing_consents_given')
                            ->boolean(),
                        Infolists\Components\TextEntry::make('created_at')
                            ->dateTime(),
                        Infolists\Components\TextEntry::make('last_active_at')
                            ->dateTime()
                            ->since(),
                    ])
                    ->columns(3),

                Infolists\Components\Section::make('Account Status')
                    ->schema([
                        Infolists\Components\TextEntry::make('banned_at')
                            ->label('Banned Since')
                            ->dateTime()
                            ->placeholder('Not banned'),
                        Infolists\Components\TextEntry::make('ban_reason')
                            ->placeholder('No ban reason'),
                        Infolists\Components\TextEntry::make('ban_until')
                            ->label('Ban Expires')
                            ->dateTime()
                            ->placeholder('Permanent ban'),
                    ])
                    ->columns(2)
                    ->visible(fn (): bool => (bool) $this->record->banned_at),

                Infolists\Components\Section::make('Activity Statistics')
                    ->schema([
                        Infolists\Components\TextEntry::make('dreams_count')
                            ->label('Total Dreams')
                            ->state(fn (): int => $this->record->dreams()->count()),
                        Infolists\Components\TextEntry::make('community_posts_count')
                            ->label('Community Posts')
                            ->state(fn (): int => $this->record->communityPosts()->count()),
                        Infolists\Components\TextEntry::make('subscriptions_count')
                            ->label('Subscriptions')
                            ->state(fn (): int => $this->record->subscriptions()->count()),
                        Infolists\Components\TextEntry::make('total_spent')
                            ->label('Total Spent')
                            ->money('USD')
                            ->state(fn (): float => $this->record->subscriptions()->sum('amount')),
                    ])
                    ->columns(4),

                Infolists\Components\Section::make('Recent Activity')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('dreams')
                            ->label('Recent Dreams')
                            ->schema([
                                Infolists\Components\TextEntry::make('title')
                                    ->limit(50),
                                Infolists\Components\TextEntry::make('recorded_at')
                                    ->dateTime()
                                    ->since(),
                            ])
                            ->state(fn () => $this->record->dreams()->latest('recorded_at')->limit(5)->get()),
                        Infolists\Components\RepeatableEntry::make('communityPosts')
                            ->label('Recent Posts')
                            ->schema([
                                Infolists\Components\TextEntry::make('content')
                                    ->limit(100),
                                Infolists\Components\TextEntry::make('created_at')
                                    ->dateTime()
                                    ->since(),
                            ])
                            ->state(fn () => $this->record->communityPosts()->latest()->limit(3)->get()),
                    ])
                    ->columns(2),
            ]);
    }
}