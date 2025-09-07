<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\AuditLog;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->visible(fn (): bool => auth()->user()->hasAdminPermission('users.create')),
            Actions\Action::make('export_all')
                ->label('Export Users')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('info')
                ->action(function (): void {
                    // Implementation would generate CSV/Excel export
                    AuditLog::logAction('users_export_requested', null, [
                        'export_type' => 'all_users',
                    ]);
                })
                ->visible(fn (): bool => auth()->user()->hasAdminPermission('analytics.export')),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All Users'),
            'admins' => Tab::make('Admin Users')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereHas('adminRoles'))
                ->badge(fn (): string => (string) $this->getModel()::whereHas('adminRoles')->count()),
            'premium' => Tab::make('Premium Users')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('subscription_status', 'premium'))
                ->badge(fn (): string => (string) $this->getModel()::where('subscription_status', 'premium')->count()),
            'banned' => Tab::make('Banned Users')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('banned_at'))
                ->badge(fn (): string => (string) $this->getModel()::whereNotNull('banned_at')->count())
                ->badgeColor('danger'),
            'active_today' => Tab::make('Active Today')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('last_active_at', '>=', now()->subDay()))
                ->badge(fn (): string => (string) $this->getModel()::where('last_active_at', '>=', now()->subDay())->count())
                ->badgeColor('success'),
        ];
    }
}