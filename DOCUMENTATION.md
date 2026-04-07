# Subscription Lifecycle Engine — Full Documentation

> **Project:** Subscription Management API  
> **Author:** Ahmed Abo Dooh  
> **Framework:** Laravel 12 (PHP 8.2+)  
> **Authentication:** Laravel Sanctum  
> **Position:** Senior Laravel Developer — Trendline (UAE)

---

## Table of Contents

1. [Project Overview](#1-project-overview)
2. [Architecture & Design Patterns](#2-architecture--design-patterns)
3. [Database Schema & ERD](#3-database-schema--erd)
4. [Models & Relationships](#4-models--relationships)
5. [API Endpoints Reference](#5-api-endpoints-reference)
6. [Subscription Lifecycle Engine](#6-subscription-lifecycle-engine)
7. [Grace Period Logic](#7-grace-period-logic)
8. [Service Layer](#8-service-layer)
9. [Event-Driven System](#9-event-driven-system)
10. [Scheduled Tasks (Cron Jobs)](#10-scheduled-tasks-cron-jobs)
11. [Frontend Application](#11-frontend-application)
12. [Project Structure](#12-project-structure)
13. [Installation & Setup](#13-installation--setup)
14. [Testing Guide](#14-testing-guide)
15. [Security Considerations](#15-security-considerations)

---

## 1. Project Overview

This project is a **standalone Subscription Management API** built with Laravel. It handles the complete lifecycle of user subscriptions including:

- **Dynamic Plan Management** with multiple billing cycles and multi-currency support
- **Subscription Lifecycle Engine** with 4 states: Trialing, Active, Past Due, Canceled
- **Grace Period Logic** — 3-day window after payment failure before cancellation
- **Automated Scheduling** — Daily cron job to process expired trials and grace periods
- **Full Frontend Dashboard** — Dark-themed SPA-like interface for managing everything

### Tech Stack

| Component | Technology |
|-----------|-----------|
| Backend Framework | Laravel 12 |
| PHP Version | 8.2+ |
| Authentication | Laravel Sanctum (Token-based) |
| Database | MySQL / SQLite / PostgreSQL |
| Frontend | Blade Templates + Vanilla JS |
| CSS | Custom CSS (no framework) |
| Icons | Font Awesome 6.5 |
| Scheduling | Laravel Task Scheduling |

---

## 2. Architecture & Design Patterns

### 2.1 Service Layer Pattern

Business logic is isolated from controllers into dedicated service classes:

```
Controller (HTTP layer) → Service (Business Logic) → Model (Data layer)
```

- **`SubscriptionService`** — Handles subscription creation and activation logic
- **`PaymentService`** — Handles payment processing and grace period initiation

**Why?** Controllers stay thin and focused on request/response. Business logic is reusable and independently testable.

### 2.2 Event-Driven Architecture

Domain events are dispatched when significant actions occur:

```
Action → Event Dispatched → Listener Handles Side Effects
```

- **`PaymentFailed`** → `HandlePaymentFailed` (logs warning)
- **`SubscriptionCanceled`** → `HandleSubscriptionCanceled` (logs info)

**Why?** Loose coupling. Adding email notifications, webhooks, or analytics later requires zero changes to core logic — just add new listeners.

### 2.3 Repository-less Direct Eloquent

Models are used directly without a repository layer because:
- The project scope doesn't require database abstraction
- Laravel Eloquent already provides a clean query interface
- Avoids unnecessary abstraction for this scale

### 2.4 Request Flow

```
HTTP Request
    ↓
Route (routes/api.php)
    ↓
Middleware (auth:sanctum)
    ↓
Controller (validates input, delegates to service)
    ↓
Service (business logic, fires events)
    ↓
Model (database operations)
    ↓
JSON Response
```

---

## 3. Database Schema & ERD

### 3.1 Entity Relationship Diagram

```
┌──────────────┐       ┌──────────────────┐       ┌─────────────────────┐
│    users     │       │      plans       │       │    plan_prices      │
├──────────────┤       ├──────────────────┤       ├─────────────────────┤
│ id (PK)      │       │ id (PK)          │       │ id (PK)             │
│ name         │       │ name             │       │ plan_id (FK → plans)│
│ email (UQ)   │       │ description      │       │ currency            │
│ password     │       │ trial_days       │       │ amount              │
│ timestamps   │       │ timestamps       │       │ billing_cycle       │
└──────┬───────┘       └────────┬─────────┘       │ timestamps          │
       │                        │                  └─────────────────────┘
       │ 1:N                    │ 1:N                       ↑
       │                        │                           │
       ▼                        ▼                           │
┌─────────────────────────────────────┐                     │
│           subscriptions             │                     │
├─────────────────────────────────────┤                     │
│ id (PK)                             │                     │
│ user_id (FK → users)                │   (price snapshot at│
│ plan_id (FK → plans)                │    subscription time)
│ status (enum)                       │
│ billing_cycle (enum)                │
│ currency                            │
│ amount                              │
│ trial_ends_at                       │
│ current_period_end                  │
│ grace_period_ends_at                │
│ timestamps                          │
└──────────────┬──────────────────────┘
               │ 1:N
               ▼
┌──────────────────────────────┐
│          payments            │
├──────────────────────────────┤
│ id (PK)                      │
│ subscription_id (FK)         │
│ amount                       │
│ currency                     │
│ status (enum)                │
│ paid_at                      │
│ timestamps                   │
└──────────────────────────────┘
```

### 3.2 Table Details

#### `users`
| Column | Type | Constraints |
|--------|------|------------|
| id | bigint | Primary Key, Auto Increment |
| name | varchar(255) | NOT NULL |
| email | varchar(255) | NOT NULL, UNIQUE |
| email_verified_at | timestamp | NULLABLE |
| password | varchar(255) | NOT NULL (hashed) |
| remember_token | varchar(100) | NULLABLE |
| created_at | timestamp | |
| updated_at | timestamp | |

#### `plans`
| Column | Type | Constraints |
|--------|------|------------|
| id | bigint | Primary Key, Auto Increment |
| name | varchar(255) | NOT NULL |
| description | text | NULLABLE |
| trial_days | integer | DEFAULT 0 |
| created_at | timestamp | |
| updated_at | timestamp | |

#### `plan_prices`
| Column | Type | Constraints |
|--------|------|------------|
| id | bigint | Primary Key, Auto Increment |
| plan_id | bigint | FK → plans.id, CASCADE DELETE |
| currency | varchar(255) | NOT NULL (AED, USD, EGP) |
| amount | decimal(10,2) | NOT NULL |
| billing_cycle | enum | 'monthly', 'yearly' |
| created_at | timestamp | |
| updated_at | timestamp | |

#### `subscriptions`
| Column | Type | Constraints |
|--------|------|------------|
| id | bigint | Primary Key, Auto Increment |
| user_id | bigint | FK → users.id, CASCADE DELETE |
| plan_id | bigint | FK → plans.id, CASCADE DELETE |
| status | enum | 'trialing', 'active', 'past_due', 'canceled' |
| billing_cycle | enum | 'monthly', 'yearly' |
| currency | varchar(255) | NOT NULL |
| amount | decimal(10,2) | NOT NULL |
| trial_ends_at | timestamp | NULLABLE |
| current_period_end | timestamp | NULLABLE |
| grace_period_ends_at | timestamp | NULLABLE |
| created_at | timestamp | |
| updated_at | timestamp | |

#### `payments`
| Column | Type | Constraints |
|--------|------|------------|
| id | bigint | Primary Key, Auto Increment |
| subscription_id | bigint | FK → subscriptions.id, CASCADE DELETE |
| amount | decimal(10,2) | NOT NULL |
| currency | varchar(255) | NOT NULL |
| status | enum | 'success', 'failed' |
| paid_at | timestamp | NULLABLE |
| created_at | timestamp | |
| updated_at | timestamp | |

### 3.3 Design Decision: Price Snapshot

When a user subscribes, the `amount` and `currency` are **copied into the subscription record** rather than referenced from `plan_prices`. This ensures that if plan prices change in the future, existing subscriptions retain their original pricing.

---

## 4. Models & Relationships

### 4.1 User Model

**File:** `app/Models/User.php`

```
Traits: HasApiTokens, HasFactory, Notifiable
Fillable: name, email, password
Hidden: password, remember_token
Casts: email_verified_at → datetime, password → hashed
```

| Relationship | Type | Target |
|-------------|------|--------|
| subscriptions() | hasMany | Subscription |

### 4.2 Plan Model

**File:** `app/Models/Plan.php`

```
Traits: HasFactory
Fillable: name, description, trial_days
```

| Relationship | Type | Target |
|-------------|------|--------|
| prices() | hasMany | PlanPrice |

### 4.3 PlanPrice Model

**File:** `app/Models/PlanPrice.php`

```
Traits: HasFactory
Fillable: plan_id, currency, amount, billing_cycle
```

| Relationship | Type | Target |
|-------------|------|--------|
| plan() | belongsTo | Plan |

### 4.4 Subscription Model

**File:** `app/Models/Subscription.php`

```
Fillable: user_id, plan_id, status, billing_cycle, currency, amount,
          trial_ends_at, current_period_end, grace_period_ends_at
Casts: trial_ends_at → datetime, current_period_end → datetime,
       grace_period_ends_at → datetime
```

| Relationship | Type | Target |
|-------------|------|--------|
| user() | belongsTo | User |
| plan() | belongsTo | Plan |
| payments() | hasMany | Payment |

### 4.5 Payment Model

**File:** `app/Models/Payment.php`

```
Fillable: subscription_id, amount, currency, status, paid_at
Casts: paid_at → datetime
```

| Relationship | Type | Target |
|-------------|------|--------|
| subscription() | belongsTo | Subscription |

---

## 5. API Endpoints Reference

### 5.1 Authentication (Public)

#### POST `/api/register`

Create a new user account and receive an API token.

**Request Body:**
```json
{
    "name": "Ahmed Abo Dooh",
    "email": "ahmed@example.com",
    "password": "123456789"
}
```

**Validation Rules:**
| Field | Rules |
|-------|-------|
| name | required |
| email | required, email, unique:users |
| password | required, min:9 |

**Success Response (200):**
```json
{
    "user": {
        "id": 1,
        "name": "Ahmed Abo Dooh",
        "email": "ahmed@example.com",
        "updated_at": "2026-04-06T10:00:00.000000Z",
        "created_at": "2026-04-06T10:00:00.000000Z"
    },
    "token": "1|abc123def456..."
}
```

**Error Response (422):**
```json
{
    "message": "The email has already been taken.",
    "errors": {
        "email": ["The email has already been taken."]
    }
}
```

---

#### POST `/api/login`

Authenticate and receive an API token.

**Request Body:**
```json
{
    "email": "ahmed@example.com",
    "password": "123456789"
}
```

**Validation Rules:**
| Field | Rules |
|-------|-------|
| email | required, email |
| password | required |

**Success Response (200):**
```json
{
    "user": {
        "id": 1,
        "name": "Ahmed Abo Dooh",
        "email": "ahmed@example.com"
    },
    "token": "2|xyz789..."
}
```

**Error Response (401):**
```json
{
    "message": "Invalid credentials"
}
```

---

### 5.2 Plans (Authenticated — `auth:sanctum`)

> All requests below require header: `Authorization: Bearer {token}`

#### GET `/api/plans`

List all plans with their prices.

**Success Response (200):**
```json
[
    {
        "id": 1,
        "name": "Premium",
        "description": "Full access to all features",
        "trial_days": 7,
        "created_at": "2026-04-06T10:00:00.000000Z",
        "updated_at": "2026-04-06T10:00:00.000000Z",
        "prices": [
            {
                "id": 1,
                "plan_id": 1,
                "currency": "AED",
                "amount": "99.99",
                "billing_cycle": "monthly",
                "created_at": "2026-04-06T10:05:00.000000Z",
                "updated_at": "2026-04-06T10:05:00.000000Z"
            },
            {
                "id": 2,
                "plan_id": 1,
                "currency": "USD",
                "amount": "29.99",
                "billing_cycle": "monthly",
                "created_at": "2026-04-06T10:06:00.000000Z",
                "updated_at": "2026-04-06T10:06:00.000000Z"
            }
        ]
    }
]
```

---

#### POST `/api/plans`

Create a new subscription plan.

**Request Body:**
```json
{
    "name": "Premium",
    "description": "Full access to all features",
    "trial_days": 7
}
```

**Validation Rules:**
| Field | Rules |
|-------|-------|
| name | required, string |
| description | nullable, string |
| trial_days | nullable, integer, min:0 |

**Success Response (201):**
```json
{
    "id": 1,
    "name": "Premium",
    "description": "Full access to all features",
    "trial_days": 7,
    "created_at": "2026-04-06T10:00:00.000000Z",
    "updated_at": "2026-04-06T10:00:00.000000Z"
}
```

---

#### POST `/api/plans/{id}/prices`

Add a price option to a plan.

**Request Body:**
```json
{
    "currency": "AED",
    "amount": 99.99,
    "billing_cycle": "monthly"
}
```

**Validation Rules:**
| Field | Rules |
|-------|-------|
| currency | required, string, in:EGP,USD,AED |
| amount | required, numeric, min:0 |
| billing_cycle | required, in:monthly,yearly |

**Success Response (201):**
```json
{
    "id": 1,
    "plan_id": 1,
    "currency": "AED",
    "amount": 99.99,
    "billing_cycle": "monthly",
    "created_at": "2026-04-06T10:05:00.000000Z",
    "updated_at": "2026-04-06T10:05:00.000000Z"
}
```

**Conflict Response (409):**
```json
{
    "message": "Price already exists for this currency and billing cycle."
}
```

---

### 5.3 Subscriptions (Authenticated — `auth:sanctum`)

#### POST `/api/subscribe`

Subscribe to a plan. If the plan has trial days, the subscription starts as `trialing`. Otherwise, it starts as `active`.

**Request Body:**
```json
{
    "plan_id": 1,
    "billing_cycle": "monthly",
    "currency": "AED"
}
```

**Validation Rules:**
| Field | Rules |
|-------|-------|
| plan_id | required, exists:plans,id |
| billing_cycle | required, in:monthly,yearly |
| currency | required, in:EGP,USD,AED |

**Business Rules:**
- User cannot subscribe if they already have an `active`, `trialing`, or `past_due` subscription
- The combination of `plan_id + billing_cycle + currency` must exist in `plan_prices`

**Success Response (201) — With Trial:**
```json
{
    "id": 1,
    "user_id": 1,
    "plan_id": 1,
    "status": "trialing",
    "billing_cycle": "monthly",
    "currency": "AED",
    "amount": "99.99",
    "trial_ends_at": "2026-04-13T10:00:00.000000Z",
    "current_period_end": null,
    "grace_period_ends_at": null,
    "created_at": "2026-04-06T10:00:00.000000Z",
    "updated_at": "2026-04-06T10:00:00.000000Z"
}
```

**Success Response (201) — Without Trial:**
```json
{
    "id": 1,
    "user_id": 1,
    "plan_id": 1,
    "status": "active",
    "billing_cycle": "monthly",
    "currency": "AED",
    "amount": "99.99",
    "trial_ends_at": null,
    "current_period_end": "2026-05-06T10:00:00.000000Z",
    "grace_period_ends_at": null
}
```

**Conflict Response (409):**
```json
{
    "message": "You already have an active subscription."
}
```

---

#### GET `/api/my-subscription`

Get all subscriptions for the authenticated user with plan details and payment history.

**Success Response (200):**
```json
[
    {
        "id": 1,
        "user_id": 1,
        "plan_id": 1,
        "status": "active",
        "billing_cycle": "monthly",
        "currency": "AED",
        "amount": "99.99",
        "trial_ends_at": null,
        "current_period_end": "2026-05-06T10:00:00.000000Z",
        "grace_period_ends_at": null,
        "plan": {
            "id": 1,
            "name": "Premium",
            "description": "Full access",
            "trial_days": 7
        },
        "payments": [
            {
                "id": 1,
                "subscription_id": 1,
                "amount": "99.99",
                "currency": "AED",
                "status": "success",
                "paid_at": "2026-04-06T10:30:00.000000Z"
            }
        ]
    }
]
```

---

#### POST `/api/cancel/{id}`

Cancel a subscription. Only the subscription owner can cancel.

**Success Response (200):**
```json
{
    "message": "Subscription canceled successfully."
}
```

**Error Response (404):** If subscription doesn't exist or doesn't belong to user.

**Side Effects:**
- Dispatches `SubscriptionCanceled` event

---

### 5.4 Payments (Authenticated — `auth:sanctum`)

#### POST `/api/pay`

Record a payment for a subscription. Simulates success or failure.

**Request Body:**
```json
{
    "subscription_id": 1,
    "status": "success"
}
```

or:

```json
{
    "subscription_id": 1,
    "status": "failed"
}
```

**Validation Rules:**
| Field | Rules |
|-------|-------|
| subscription_id | required, exists:subscriptions,id |
| status | required, in:success,failed |

**Business Rules:**
- Only the subscription owner can make payments

**Success Payment Response (200):**
```json
{
    "id": 1,
    "user_id": 1,
    "plan_id": 1,
    "status": "active",
    "current_period_end": "2026-05-06T10:30:00.000000Z",
    "grace_period_ends_at": null
}
```

**Failed Payment Response (200):**
```json
{
    "id": 1,
    "user_id": 1,
    "plan_id": 1,
    "status": "past_due",
    "current_period_end": "2026-05-06T10:00:00.000000Z",
    "grace_period_ends_at": "2026-04-09T10:30:00.000000Z"
}
```

**Side Effects on Failure:**
- Creates a Payment record with `status: failed`
- Sets subscription to `past_due`
- Sets `grace_period_ends_at` to 3 days from now
- Dispatches `PaymentFailed` event

**Side Effects on Success:**
- Creates a Payment record with `status: success`, `paid_at: now()`
- Sets subscription to `active`
- Extends `current_period_end` by billing cycle (1 month or 1 year)
- Clears `grace_period_ends_at`

---

## 6. Subscription Lifecycle Engine

### 6.1 State Machine

```
                    ┌─────────────────────────────────────────┐
                    │                                         │
                    ▼                                         │
╔═══════════╗    ╔═══════════╗    ╔═══════════╗    ╔═══════════════╗
║ TRIALING  ║───>║  ACTIVE   ║───>║ PAST_DUE  ║───>║   CANCELED    ║
╚═══════════╝    ╚═══════════╝    ╚═══════════╝    ╚═══════════════╝
  Trial ends       Payment          Grace period        Terminal
  (auto/cron)      fails            expires (cron)      state
                                         │
                                         │ Payment
                                         │ succeeds
                                         │
                                         └──────> Back to ACTIVE
```

### 6.2 State Descriptions

| State | Description | Access Granted? | How to Enter | How to Exit |
|-------|-------------|:-:|--------------|-------------|
| **trialing** | User is on a free trial | Yes | Subscribe to a plan with `trial_days > 0` | Trial expires → cron moves to `active` |
| **active** | Subscription is paid and running | Yes | Successful payment, trial ends, or plan with no trial | Payment fails → `past_due`, manual cancel → `canceled` |
| **past_due** | Payment failed, grace period active | Yes | Payment failure | Successful payment → `active`, grace period expires → `canceled` |
| **canceled** | Subscription is terminated | No | Grace period expires (cron), manual cancel | Terminal state — user must create new subscription |

### 6.3 Transition Rules

| From | To | Trigger | Handler |
|------|----|---------|---------|
| trialing | active | `trial_ends_at <= now()` | `CheckSubscriptions` cron |
| active | past_due | Payment with `status: failed` | `PaymentService::handlePayment()` |
| past_due | active | Payment with `status: success` | `PaymentService::handlePayment()` |
| past_due | canceled | `grace_period_ends_at <= now()` | `CheckSubscriptions` cron |
| any (non-canceled) | canceled | User requests cancellation | `SubscriptionController::cancel()` |

---

## 7. Grace Period Logic

### 7.1 Overview

When a payment fails, the system does **not** immediately revoke access. Instead, it enters a **3-day Grace Period** to give the user time to resolve payment issues.

### 7.2 Flow

```
Payment Fails
    │
    ├─ 1. Subscription status → past_due
    ├─ 2. grace_period_ends_at → now() + 3 days
    ├─ 3. Access remains GRANTED
    ├─ 4. PaymentFailed event dispatched
    │
    ├─── [ Within 3 days: User pays successfully ]
    │         │
    │         ├─ status → active
    │         ├─ current_period_end → extended
    │         └─ grace_period_ends_at → null
    │
    └─── [ After 3 days: No payment received ]
              │
              ├─ Daily cron finds grace_period_ends_at <= now()
              ├─ status → canceled
              ├─ SubscriptionCanceled event dispatched
              └─ Access REVOKED
```

### 7.3 Implementation Details

**Setting grace period** — `PaymentService::handlePayment()`:
```php
$subscription->status = 'past_due';
$subscription->grace_period_ends_at = Carbon::now()->addDays(3);
event(new PaymentFailed($subscription));
```

**Clearing grace period on success** — `PaymentService::handlePayment()`:
```php
$subscription->status = 'active';
$subscription->grace_period_ends_at = null;
$subscription->current_period_end = $this->extendPeriod($subscription);
```

**Auto-cancellation** — `CheckSubscriptions` command:
```php
$pastDueSubscriptions = Subscription::where('status', 'past_due')
    ->whereNotNull('grace_period_ends_at')
    ->where('grace_period_ends_at', '<=', $now)
    ->get();

foreach ($pastDueSubscriptions as $subscription) {
    $subscription->status = 'canceled';
    $subscription->save();
    event(new SubscriptionCanceled($subscription));
}
```

---

## 8. Service Layer

### 8.1 SubscriptionService

**File:** `app/Services/SubscriptionService.php`

| Method | Description |
|--------|-------------|
| `createSubscription($user, $plan, $price)` | Creates a new subscription. Sets status to `trialing` if plan has trial days, otherwise `active`. Snapshots amount and currency from the price. |
| `activateSubscription($subscription)` | Activates a subscription (used after trial ends). Sets `current_period_end` based on billing cycle. |
| `calculatePeriodEnd($cycle)` | Private. Returns `now() + 1 month` for monthly, `now() + 1 year` for yearly. |

### 8.2 PaymentService

**File:** `app/Services/PaymentService.php`

| Method | Description |
|--------|-------------|
| `handlePayment($subscription, $status)` | Creates a Payment record. On success: activates subscription, extends period, clears grace. On failure: sets `past_due`, starts 3-day grace, fires `PaymentFailed` event. |
| `extendPeriod($subscription)` | Private. Returns `now() + 1 month` for monthly, `now() + 1 year` for yearly. |

---

## 9. Event-Driven System

### 9.1 Events

| Event | Dispatched When | Payload |
|-------|----------------|---------|
| `PaymentFailed` | A payment with `status: failed` is recorded | `Subscription $subscription` |
| `SubscriptionCanceled` | Subscription is canceled (manual or auto) | `Subscription $subscription` |

### 9.2 Listeners

| Listener | Handles | Action |
|----------|---------|--------|
| `HandlePaymentFailed` | `PaymentFailed` | Logs a warning: "Payment failed for subscription ID: {id}" |
| `HandleSubscriptionCanceled` | `SubscriptionCanceled` | Logs info: "Subscription canceled ID: {id}" |

### 9.3 Registration

Events and listeners are registered in `app/Providers/EventServiceProvider.php`:

```php
protected $listen = [
    PaymentFailed::class => [
        HandlePaymentFailed::class,
    ],
    SubscriptionCanceled::class => [
        HandleSubscriptionCanceled::class,
    ],
];
```

The `EventServiceProvider` is registered in `bootstrap/providers.php`.

### 9.4 Extending the Event System

To add email notifications on payment failure, create a new listener:

```php
// app/Listeners/SendPaymentFailedEmail.php
class SendPaymentFailedEmail {
    public function handle(PaymentFailed $event) {
        Mail::to($event->subscription->user)->send(
            new PaymentFailedNotification($event->subscription)
        );
    }
}
```

Then register it in `EventServiceProvider`:
```php
PaymentFailed::class => [
    HandlePaymentFailed::class,
    SendPaymentFailedEmail::class,  // Add here
],
```

**No changes to `PaymentService` or any controller needed.** This is the power of event-driven architecture.

---

## 10. Scheduled Tasks (Cron Jobs)

### 10.1 CheckSubscriptions Command

**File:** `app/Console/Commands/CheckSubscriptions.php`  
**Signature:** `php artisan subscriptions:check`  
**Schedule:** Daily (configured in `routes/console.php`)

This command performs two critical checks:

#### Task 1: Expire Trials

Finds all subscriptions where:
- `status = 'trialing'`
- `trial_ends_at <= now()`

Action: Sets status to `active`, calculates `current_period_end`.

#### Task 2: Cancel Expired Grace Periods

Finds all subscriptions where:
- `status = 'past_due'`
- `grace_period_ends_at <= now()`

Action: Sets status to `canceled`, fires `SubscriptionCanceled` event.

### 10.2 Schedule Configuration

**File:** `routes/console.php`

```php
Schedule::command('subscriptions:check')->daily();
```

### 10.3 Server Crontab Setup

Add to your server's crontab:

```bash
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

This runs Laravel's scheduler every minute. Laravel internally determines which commands are due to run.

### 10.4 Manual Execution

```bash
php artisan subscriptions:check
```

Output example:
```
Trial ended → Activated subscription ID: 3
Trial ended → Activated subscription ID: 7
Grace expired → Canceled subscription ID: 5
```

---

## 11. Frontend Application

### 11.1 Overview

The project includes a complete frontend dashboard built with Blade templates, custom CSS, and vanilla JavaScript. It provides a dark-themed, modern interface for managing all aspects of the subscription system.

### 11.2 Pages

| Page | URL | Description |
|------|-----|-------------|
| Login | `/login` | Email/password authentication |
| Register | `/register` | New user registration |
| Dashboard | `/dashboard` | Main application (SPA-like) |

### 11.3 Dashboard Sections

| Section | Features |
|---------|----------|
| **Dashboard** | Stats overview (total plans, subscriptions, active, payments), lifecycle diagram |
| **Plans** | View plans, create plans, add prices with multi-currency support |
| **Subscriptions** | View subscriptions with status badges, payment history, pay/cancel/simulate-failure actions |
| **Payments** | Full payment history table across all subscriptions |

### 11.4 Frontend Architecture

- **Authentication:** Token stored in `localStorage`, auto-set on register/login
- **API Communication:** `apiCall()` helper wraps `fetch()` with auth headers and error handling
- **Navigation:** Client-side section switching (no page reload)
- **Modals:** Create Plan, Add Price, Subscribe
- **Toast Notifications:** Success/error feedback
- **Responsive:** Mobile sidebar toggle

### 11.5 Files

```
public/
├── css/app.css          → All styles (dark theme, components, responsive)
└── js/app.js            → All JavaScript (API calls, DOM manipulation)

resources/views/
├── layouts/app.blade.php    → Base layout (head, Font Awesome, CSS/JS)
├── auth/
│   ├── login.blade.php      → Login page
│   └── register.blade.php   → Registration page
└── dashboard.blade.php      → Main dashboard (all sections + modals)
```

---

## 12. Project Structure

```
task/
├── app/
│   ├── Console/
│   │   └── Commands/
│   │       └── CheckSubscriptions.php      ← Daily cron command
│   ├── Events/
│   │   ├── PaymentFailed.php               ← Payment failure event
│   │   └── SubscriptionCanceled.php        ← Cancellation event
│   ├── Http/
│   │   └── Controllers/
│   │       ├── AuthController.php          ← Register & Login
│   │       ├── PlanController.php          ← CRUD for plans & prices
│   │       └── SubscriptionController.php  ← Subscribe, pay, cancel
│   ├── Listeners/
│   │   ├── HandlePaymentFailed.php         ← Logs payment failures
│   │   └── HandleSubscriptionCanceled.php  ← Logs cancellations
│   ├── Models/
│   │   ├── Payment.php                     ← Payment record
│   │   ├── Plan.php                        ← Subscription plan
│   │   ├── PlanPrice.php                   ← Price per currency/cycle
│   │   ├── Subscription.php                ← User subscription
│   │   └── User.php                        ← Authenticated user
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   └── EventServiceProvider.php        ← Event/listener mapping
│   └── Services/
│       ├── PaymentService.php              ← Payment business logic
│       └── SubscriptionService.php         ← Subscription business logic
├── bootstrap/
│   ├── app.php                             ← App configuration
│   └── providers.php                       ← Registered providers
├── database/
│   └── migrations/
│       ├── create_users_table.php
│       ├── create_personal_access_tokens_table.php
│       ├── create_plans_table.php
│       ├── create_plan_prices_table.php
│       ├── create_subscriptions_table.php
│       └── create_payments_table.php
├── public/
│   ├── css/app.css                         ← Frontend styles
│   └── js/app.js                           ← Frontend JavaScript
├── resources/views/
│   ├── layouts/app.blade.php               ← Base layout
│   ├── auth/login.blade.php                ← Login page
│   ├── auth/register.blade.php             ← Register page
│   └── dashboard.blade.php                 ← Main dashboard
├── routes/
│   ├── api.php                             ← API routes
│   ├── web.php                             ← Web routes
│   └── console.php                         ← Scheduled tasks
├── subscription-api.postman_collection.json ← Postman collection
├── subscription-api.postman_environment.json ← Postman environment
├── DOCUMENTATION.md                         ← This file
└── README.md                                ← Quick start guide
```

---

## 13. Installation & Setup

### 13.1 Requirements

- PHP 8.2 or higher
- Composer
- MySQL / SQLite / PostgreSQL
- Node.js (optional, for frontend assets)

### 13.2 Step-by-Step

```bash
# 1. Clone the repository
git clone <repository-url>
cd task

# 2. Install PHP dependencies
composer install

# 3. Configure environment
cp .env.example .env
php artisan key:generate

# 4. Configure database in .env
# For MySQL:
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=subscription_engine
DB_USERNAME=root
DB_PASSWORD=

# For SQLite (simpler):
DB_CONNECTION=sqlite
# Then create the database file:
touch database/database.sqlite

# 5. Run migrations
php artisan migrate

# 6. Start the server
php artisan serve
```

### 13.3 Access the Application

- **Frontend:** http://localhost:8000 (redirects to login)
- **API Base:** http://localhost:8000/api

### 13.4 Postman Setup

1. Open Postman
2. Import `subscription-api.postman_collection.json`
3. Import `subscription-api.postman_environment.json`
4. Select "Subscription Engine - Local" environment
5. Run Register → token is saved automatically
6. Test all endpoints

---

## 14. Testing Guide

### 14.1 Complete Test Scenario

Follow this sequence to test the full subscription lifecycle:

```
Step 1: Register a user
        POST /api/register → Get token

Step 2: Create a plan with trial
        POST /api/plans → { name: "Premium", trial_days: 7 }

Step 3: Add prices to the plan
        POST /api/plans/1/prices → { currency: "AED", amount: 99.99, billing_cycle: "monthly" }
        POST /api/plans/1/prices → { currency: "USD", amount: 29.99, billing_cycle: "monthly" }

Step 4: Subscribe
        POST /api/subscribe → { plan_id: 1, billing_cycle: "monthly", currency: "AED" }
        ✓ Status should be "trialing"

Step 5: Simulate trial expiry
        php artisan subscriptions:check
        ✓ Status should be "active" (if trial_ends_at has passed)

Step 6: Make a successful payment
        POST /api/pay → { subscription_id: 1, status: "success" }
        ✓ Status: "active", current_period_end extended

Step 7: Simulate payment failure
        POST /api/pay → { subscription_id: 1, status: "failed" }
        ✓ Status: "past_due", grace_period_ends_at set to +3 days

Step 8: Recover from failure
        POST /api/pay → { subscription_id: 1, status: "success" }
        ✓ Status: "active", grace_period_ends_at cleared

Step 9: Simulate failure + grace expiry
        POST /api/pay → { subscription_id: 1, status: "failed" }
        (wait 3 days or manually update grace_period_ends_at in DB)
        php artisan subscriptions:check
        ✓ Status: "canceled"

Step 10: Verify canceled user can re-subscribe
         POST /api/subscribe → { plan_id: 1, billing_cycle: "monthly", currency: "AED" }
         ✓ New subscription created
```

### 14.2 Edge Cases to Test

| Scenario | Expected Result |
|----------|----------------|
| Subscribe with no matching price | 404 Not Found |
| Subscribe while already subscribed (active) | 409 Conflict |
| Subscribe while in trial | 409 Conflict |
| Subscribe while past_due | 409 Conflict |
| Subscribe after canceled | 201 Created (allowed) |
| Pay for another user's subscription | 404 Not Found |
| Cancel another user's subscription | 404 Not Found |
| Add duplicate price (same currency + cycle) | 409 Conflict |
| Register with existing email | 422 Validation Error |
| Login with wrong password | 401 Unauthorized |
| Access API without token | 401 Unauthenticated |
| Register with password < 9 chars | 422 Validation Error |

### 14.3 Testing the Cron Job

```bash
# Run manually
php artisan subscriptions:check

# Check Laravel logs for output
tail -f storage/logs/laravel.log
```

---

## 15. Security Considerations

### 15.1 Implemented Security Measures

| Measure | Implementation |
|---------|---------------|
| **Password Hashing** | `Hash::make()` via Eloquent `hashed` cast |
| **API Token Auth** | Laravel Sanctum — tokens are hashed in database |
| **Input Validation** | Request validation on every endpoint |
| **Ownership Checks** | Users can only access/modify their own subscriptions |
| **SQL Injection Prevention** | Eloquent ORM parameterized queries |
| **Mass Assignment Protection** | `$fillable` whitelists on all models |
| **Cascade Deletes** | Foreign keys with `cascadeOnDelete` for data integrity |
| **CSRF Protection** | Enabled for web routes via middleware |
| **XSS Prevention** | `escHtml()` function in frontend JavaScript |

### 15.2 Authentication Flow

```
Register/Login → Receive Sanctum Token → Send in Authorization Header → Middleware Validates
```

The token is stored in `personal_access_tokens` table (hashed). The plain text token is only returned once during creation and stored client-side in `localStorage`.

---

*Built by Ahmed Abo Dooh — Subscription Lifecycle Engine for Trendline UAE*
