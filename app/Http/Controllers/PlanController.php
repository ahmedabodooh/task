<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\PlanPrice;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    // GET /api/plans
    public function index()
    {
        $plans = Plan::with('prices')->get();
        return response()->json($plans);
    }

    // POST /api/plans
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'description' => 'nullable|string',
            'trial_days' => 'nullable|integer|min:0',
        ]);

        $plan = Plan::create([
            'name' => $request->name,
            'description' => $request->description,
            'trial_days' => $request->trial_days ?? 0,
        ]);

        return response()->json($plan, 201);
    }

    // POST /api/plans/{id}/prices
    public function addPrice(Request $request, $id)
    {
        $request->validate([
            'currency' => 'required|string|in:EGP,USD,AED',
            'amount' => 'required|numeric|min:0',
            'billing_cycle' => 'required|in:monthly,yearly',
        ]);

        $plan = Plan::findOrFail($id);

        $exists = PlanPrice::where('plan_id', $plan->id)
            ->where('currency', $request->currency)
            ->where('billing_cycle', $request->billing_cycle)
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Price already exists for this currency and billing cycle.'], 409);
        }

        $price = PlanPrice::create([
            'plan_id' => $plan->id,
            'currency' => $request->currency,
            'amount' => $request->amount,
            'billing_cycle' => $request->billing_cycle,
        ]);

        return response()->json($price, 201);
    }
}
