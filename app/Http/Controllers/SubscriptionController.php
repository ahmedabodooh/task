<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\Subscription;
use App\Services\SubscriptionService;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    protected $subscriptionService;
    protected $paymentService;

    public function __construct(
        SubscriptionService $subscriptionService,
        PaymentService $paymentService
    ) {
        $this->subscriptionService = $subscriptionService;
        $this->paymentService = $paymentService;
    }

    // الاشتراك
    public function subscribe(Request $request)
    {
        $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'billing_cycle' => 'required|in:monthly,yearly',
            'currency' => 'required|in:EGP,USD,AED',
        ]);

        $existing = Subscription::where('user_id', auth()->id())
            ->whereIn('status', ['trialing', 'active', 'past_due'])
            ->first();

        if ($existing) {
            return response()->json(['message' => 'You already have an active subscription.'], 409);
        }

        $plan = Plan::findOrFail($request->plan_id);

        $price = PlanPrice::where('plan_id', $plan->id)
            ->where('billing_cycle', $request->billing_cycle)
            ->where('currency', $request->currency)
            ->firstOrFail();

        $subscription = $this->subscriptionService->createSubscription(
            auth()->user(),
            $plan,
            $price
        );

        return response()->json($subscription, 201);
    }

    // الدفع
    public function pay(Request $request)
    {
        $request->validate([
            'subscription_id' => 'required|exists:subscriptions,id',
            'status' => 'required|in:success,failed',
        ]);

        $subscription = Subscription::where('id', $request->subscription_id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $updated = $this->paymentService->handlePayment($subscription, $request->status);

        return response()->json($updated);
    }

    // عرض الاشتراك
    public function mySubscription()
    {
        $subscriptions = auth()->user()->subscriptions()->with('plan', 'payments')->get();
        return response()->json($subscriptions);
    }

    // cancel
    public function cancel($id)
    {
        $subscription = Subscription::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $subscription->status = 'canceled';
        $subscription->save();

        event(new \App\Events\SubscriptionCanceled($subscription));

        return response()->json(['message' => 'Subscription canceled successfully.']);
    }
}
