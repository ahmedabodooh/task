<?php

namespace App\Listeners;

use App\Events\PaymentFailed;

class HandlePaymentFailed
{
    public function handle(PaymentFailed $event)
    {
        \Log::warning("Payment failed for subscription ID: " . $event->subscription->id);
    }
}
