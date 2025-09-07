<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\AuditLog;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function afterCreate(): void
    {
        AuditLog::logUserAction('user_created', $this->record, [
            'created_via' => 'admin_panel',
            'admin_roles' => $this->record->adminRoles->pluck('slug')->toArray(),
        ]);
    }
}