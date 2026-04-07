<?php

namespace App\Listeners;

use App\Events\SubscriptionCanceled;

class HandleSubscriptionCanceled
{
    public function handle(SubscriptionCanceled $event)
    {
        \Log::info("Subscription canceled ID: " . $event->subscription->id);
    }
}
