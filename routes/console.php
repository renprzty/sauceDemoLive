<?php

use App\Jobs\NotifyContact;
use App\Models\ContactMessage;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('contact:prune', function () {
    $count = ContactMessage::where('created_at', '<=', now()->subDays(config('portfolio.retention')))->delete();
    $this->info("Removed {$count} expired messages.");
});
Artisan::command('contact:deliver', function () {
    ContactMessage::whereNull('delivered_at')->select('id')->chunkById(100, function ($messages) {
        foreach ($messages as $message) {
            NotifyContact::dispatch($message->id);
        }
    });
});
Schedule::command('contact:deliver')->everyMinute()->withoutOverlapping(5);
Schedule::command('contact:prune')->daily();
