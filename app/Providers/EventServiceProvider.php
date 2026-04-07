<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        \App\Events\PaymentFailed::class => [
            \App\Listeners\HandlePaymentFailed::class,
        ],

        \App\Events\SubscriptionCanceled::class => [
            \App\Listeners\HandleSubscriptionCanceled::class,
        ],
    ];
}

