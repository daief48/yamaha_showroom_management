<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendNotificationEmail implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $to, public string $subject, public string $body, public ?string $url = null) {}

    public function handle(): void
    {
        $text = $this->body.($this->url ? "\n\n".url($this->url) : '');
        Mail::raw($text, fn ($m) => $m->to($this->to)->subject($this->subject));
    }
}
