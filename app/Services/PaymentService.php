<?php

namespace App\Services;

use App\Models\Payment;
use Carbon\Carbon;
use App\Events\PaymentFailed;


class PaymentService
{
    public function handlePayment($subscription, $status)
    {
        Payment::create([
            'subscription_id' => $subscription->id,
            'amount' => $subscription->amount,
            'currency' => $subscription->currency,
            'status' => $status,
            'paid_at' => $status === 'success' ? Carbon::now() : null,
        ]);

        if ($status === 'success') {
            $subscription->status = 'active';
            $subscription->current_period_end = $this->extendPeriod($subscription);
            $subscription->grace_period_ends_at = null;
        } else {
            $subscription->status = 'past_due';
            $subscription->grace_period_ends_at = Carbon::now()->addDays(3);

            event(new PaymentFailed($subscription));
        }

        $subscription->save();

        return $subscription;
    }

    private function extendPeriod($subscription)
    {
        return $subscription->billing_cycle === 'monthly'
            ? Carbon::now()->addMonth()
            : Carbon::now()->addYear();
    }

}
