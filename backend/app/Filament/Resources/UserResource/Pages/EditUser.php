<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\AuditLog;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make()
                ->visible(fn (): bool => auth()->user()->hasAdminPermission('users.delete') && !$this->record->isSuperAdmin()),
            Actions\RestoreAction::make()
                ->visible(fn (): bool => auth()->user()->hasAdminPermission('users.create')),
            Actions\ForceDeleteAction::make()
                ->visible(fn (): bool => auth()->user()->hasAdminPermission('compliance.delete_data') && !$this->record->isSuperAdmin()),
            Actions\Action::make('export_user_data')
                ->label('Export User Data')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('info')
                ->url(fn (): string => route('admin.users.export-data', $this->record))
                ->openUrlInNewTab()
                ->visible(fn (): bool => auth()->user()->hasAdminPermission('compliance.export_data')),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function afterSave(): void
    {
        $changes = $this->record->getChanges();
        if (!empty($changes)) {
            AuditLog::logUserAction('user_updated', $this->record, [
                'updated_via' => 'admin_panel',
                'updated_fields' => array_keys($changes),
                'changes' => $changes,
            ]);
        }
    }
}