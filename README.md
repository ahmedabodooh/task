# Subscription Lifecycle Engine API

A standalone Subscription Management API built with Laravel, featuring dynamic pricing, multi-currency support, and a complete subscription lifecycle with grace period logic.

## Architecture Decisions

### Design Patterns
- **Service Layer Pattern**: Business logic is isolated in `SubscriptionService` and `PaymentService`, keeping controllers thin and focused on HTTP concerns.
- **Event-Driven Architecture**: Domain events (`PaymentFailed`, `SubscriptionCanceled`) are dispatched and handled via Laravel's event system, allowing loose coupling and easy extensibility.
- **Separation of Concerns**: Models handle relationships and casting, controllers handle request/response, services handle business logic.

### Database Design
- **Plans** are separated from **PlanPrices** to support multiple billing cycles and currencies per plan without data duplication.
- **Subscriptions** store a snapshot of `amount` and `currency` at subscription time, so future plan price changes don't affect existing subscriptions.
- **Payments** track each payment attempt (success or failure) for full audit history.

### Subscription Lifecycle
```
Trialing → Active → Past Due → Canceled
                ↑         |
                └─────────┘ (successful payment within grace period)
```

- **Trialing**: Assigned when a plan has `trial_days > 0`. A daily cron job transitions expired trials to Active.
- **Active**: A successfully paid subscription. `current_period_end` is set based on the billing cycle.
- **Past Due**: Set when a payment fails. A 3-day grace period begins — access is still granted.
- **Canceled**: Set when the grace period expires (automated via cron) or when the user manually cancels.

### Grace Period Logic
When a payment fails:
1. Status becomes `past_due`
2. `grace_period_ends_at` is set to 3 days from now
3. Access remains granted during this window
4. A `PaymentFailed` event is dispatched
5. If a successful payment comes within 3 days → status returns to `active`
6. If no payment by grace period end → daily cron cancels the subscription

## Tech Stack
- **Laravel 12** (PHP 8.2+)
- **Laravel Sanctum** for API token authentication
- **MySQL/SQLite** (any Laravel-supported database)

## Setup Instructions

### 1. Clone the repository
```bash
git clone <repository-url>
cd task
```

### 2. Install dependencies
```bash
composer install
```

### 3. Configure environment
```bash
cp .env.example .env
php artisan key:generate
```

Update `.env` with your database credentials:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=subscription_engine
DB_USERNAME=root
DB_PASSWORD=
```

### 4. Run migrations
```bash
php artisan migrate
```

### 5. Start the server
```bash
php artisan serve
```

The API will be available at `http://localhost:8000/api`

### 6. Schedule the cron job
Add to your server's crontab:
```bash
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

Or run manually:
```bash
php artisan subscriptions:check
```

## API Endpoints

### Authentication
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/register` | Register a new user |
| POST | `/api/login` | Login and get token |

### Plans (Authenticated)
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/plans` | List all plans with prices |
| POST | `/api/plans` | Create a new plan |
| POST | `/api/plans/{id}/prices` | Add a price to a plan |

### Subscriptions (Authenticated)
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/subscribe` | Subscribe to a plan |
| POST | `/api/pay` | Record a payment (success/failed) |
| GET | `/api/my-subscription` | View my subscriptions |
| POST | `/api/cancel/{id}` | Cancel a subscription |

### Example Requests

**Register:**
```json
POST /api/register
{
    "name": "Ahmed",
    "email": "ahmed@example.com",
    "password": "password123"
}
```

**Create Plan:**
```json
POST /api/plans
{
    "name": "Premium",
    "description": "Premium plan with all features",
    "trial_days": 7
}
```

**Add Price:**
```json
POST /api/plans/1/prices
{
    "currency": "AED",
    "amount": 99.99,
    "billing_cycle": "monthly"
}
```

**Subscribe:**
```json
POST /api/subscribe
{
    "plan_id": 1,
    "billing_cycle": "monthly",
    "currency": "AED"
}
```

**Payment:**
```json
POST /api/pay
{
    "subscription_id": 1,
    "status": "success"
}
```

## Scheduled Tasks
The `subscriptions:check` command runs daily and handles:
1. **Expired Trials**: Transitions `trialing` subscriptions past their `trial_ends_at` to `active`
2. **Expired Grace Periods**: Cancels `past_due` subscriptions past their `grace_period_ends_at`
