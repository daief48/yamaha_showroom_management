<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;

/** Sends an announcement to one user or every active customer (chunked). */
class BroadcastNotification implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function __construct(
        public string $title,
        public ?string $body = null,
        public ?string $url = null,
        public ?int $userId = null,
        public bool $email = false,
    ) {}

    public function handle(): void
    {
        $send = fn (User $u) => NotificationService::user($u, 'announcement', $this->title, $this->body, $this->url, [], $this->email);

        if ($this->userId) {
            if ($u = User::find($this->userId)) {
                $send($u);
            }

            return;
        }
        User::query()->where('is_active', true)->whereHas('role', fn ($q) => $q->where('slug', 'customer'))
            ->chunkById(200, fn ($users) => $users->each($send));
    }
}
