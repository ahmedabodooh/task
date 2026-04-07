<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Subscription;
use Carbon\Carbon;
use App\Events\SubscriptionCanceled;


class CheckSubscriptions extends Command
{
    protected $signature = 'subscriptions:check';
    protected $description = 'Check subscriptions for trial expiry and grace period انتهاء';

    public function handle()
    {
        $now = Carbon::now();

        $trialSubscriptions = Subscription::where('status', 'trialing')
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<=', $now)
            ->get();

        foreach ($trialSubscriptions as $subscription) {
            $subscription->status = 'active';
            $subscription->current_period_end = $this->calculatePeriodEnd($subscription->billing_cycle);
            $subscription->save();

            $this->info("Trial ended → Activated subscription ID: " . $subscription->id);
        }

        $pastDueSubscriptions = Subscription::where('status', 'past_due')
            ->whereNotNull('grace_period_ends_at')
            ->where('grace_period_ends_at', '<=', $now)
            ->get();

        foreach ($pastDueSubscriptions as $subscription) {
            $subscription->status = 'canceled';
            $subscription->save();

            $this->info("Grace expired → Canceled subscription ID: " . $subscription->id);
            event(new SubscriptionCanceled($subscription));
        }

        return Command::SUCCESS;
    }

    private function calculatePeriodEnd($cycle)
    {
        return $cycle === 'monthly'
            ? Carbon::now()->addMonth()
            : Carbon::now()->addYear();
    }
}
