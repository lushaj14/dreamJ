<?php

namespace App\Domain\Analysis\Events;

use App\Domain\Auth\Models\User;
use App\Domain\Dreams\Models\Dream;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DreamAnalysisRequested
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Dream $dream,
        public User $user
    ) {}
}