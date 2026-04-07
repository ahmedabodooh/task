<?php

namespace App\Services;

use App\Models\Subscription;
use Carbon\Carbon;

class SubscriptionService
{
    public function createSubscription($user, $plan, $price)
    {
        $subscription = new Subscription();

        $subscription->user_id = $user->id;
        $subscription->plan_id = $plan->id;
        $subscription->billing_cycle = $price->billing_cycle;
        $subscription->currency = $price->currency;
        $subscription->amount = $price->amount;

        if ($plan->trial_days > 0) {
            $subscription->status = 'trialing';
            $subscription->trial_ends_at = Carbon::now()->addDays($plan->trial_days);
        } else {
            $subscription->status = 'active';
            $subscription->current_period_end = $this->calculatePeriodEnd($price->billing_cycle);
        }

        $subscription->save();

        return $subscription;
    }

    public function activateSubscription($subscription)
    {
        $subscription->status = 'active';
        $subscription->current_period_end = $this->calculatePeriodEnd($subscription->billing_cycle);
        $subscription->grace_period_ends_at = null;
        $subscription->save();
    }

    private function calculatePeriodEnd($cycle)
    {
        return $cycle === 'monthly'
            ? Carbon::now()->addMonth()
            : Carbon::now()->addYear();
    }
}
