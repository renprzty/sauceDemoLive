<?php

namespace App\Jobs;

use App\Models\ContactMessage;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;

class NotifyContact implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 3600;

    public function uniqueId(): string
    {
        return (string) $this->messageId;
    }

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public int $messageId) {}

    public function handle(): void
    {
        $contact = ContactMessage::find($this->messageId);
        if ($contact === null || $contact->delivered_at !== null) {
            return;
        }
        Mail::raw($contact->name."\n".$contact->email."\n\n".$contact->message, function (Message $mail) {
            $mail->to(config('portfolio.recipient'))->subject('Portfolio contact');
        });
        $contact->delivered_at = now();
        $contact->save();
    }
}
