<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\GravityService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RecalculateGravityJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 120;

    public function __construct(public readonly string $userId) {}

    public function handle(GravityService $gravityService): void
    {
        $user = User::with('orbitalWeights')->findOrFail($this->userId);
        $gravityService->recalculateAllForUser($user);
    }
}
