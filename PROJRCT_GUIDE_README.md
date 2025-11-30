# Flash Sale Checkout System

A high-concurrency flash sale system built with Laravel that prevents overselling using a hold-based reservation system with database-level concurrency control.

## 📋 Table of Contents

- [Assumptions and Invariants](#assumptions-and-invariants)
- [Getting Started](#getting-started)
- [Running the Application](#running-the-application)
- [Running Tests](#running-tests)
- [Logs and Metrics](#logs-and-metrics)
- [API Documentation](#api-documentation)
- [Architecture](#architecture)

---

## 🔒 Assumptions and Invariants

### Assumptions

1. **Database Engine**
   - MySQL with InnoDB engine (required for row-level locking)
   - Database supports `SELECT FOR UPDATE` for pessimistic locking
   - Foreign key constraints are enforced

2. **Product Configuration**
   - Product ID 1 is the flash sale product (seeded by default)
   - Product has finite stock (`stock` field)
   - Sale window is defined by `sale_starts_at` and `sale_ends_at` timestamps

3. **Hold Configuration**
   - Hold TTL is fixed at 2 minutes (configurable in `HoldService::HOLD_TTL_MINUTES`)
   - Holds are automatically expired based on `expires_at` timestamp
   - Active holds are those where `expires_at > NOW()` AND `consumed_at IS NULL`

4. **Payment Processing**
   - Payment providers send webhooks with `provider_event_id` for idempotency
   - Webhook payload structure follows common patterns (Stripe-like format)
   - Payment provider signature verification is mocked (production should implement real verification)

5. **Concurrency Model**
   - Single product row lock per transaction (pessimistic locking)
   - Short-lived transactions to minimize lock contention
   - Cache is used for read optimization but not for correctness (database is source of truth)

6. **Idempotency**
   - Checkout requires `Idempotency-Key` header (UUID format)
   - Webhooks use `provider_event_id` for deduplication
   - Idempotency keys are scoped (checkout vs webhook)

### Invariants Enforced

1. **No Overselling Invariant**
   ```
   Available = Stock - Sold - Active_Holds
   WHERE Active_Holds = holds WHERE expires_at > NOW() AND consumed_at IS NULL
   ```
   - Enforced through database locks (`SELECT FOR UPDATE`)
   - Availability calculation happens within transaction
   - Hold creation fails if `available <= 0`

2. **Hold Uniqueness Invariant**
   - Each hold can only be consumed once
   - Once `consumed_at` is set, hold cannot be used again
   - Order creation requires valid, unexpired, unconsumed hold

3. **Order-Hold Relationship Invariant**
   - One order per hold (enforced by unique constraint on `orders.hold_id`)
   - Hold must belong to the same user_ref as checkout request
   - Hold must be valid (not expired, not consumed) at checkout time

4. **Stock Accounting Invariant**
   - `sold` count is incremented only on successful payment (webhook)
   - Stock accounting uses Option B: increment `sold` on payment confirmation
   - `sold` count never exceeds `stock` count

5. **Sale Window Invariant**
   - Holds and checkout are only allowed during sale window
   - Sale window: `sale_starts_at <= NOW() <= sale_ends_at`
   - Returns 403 Forbidden if sale hasn't started or has ended

6. **Idempotency Invariant**
   - Same `Idempotency-Key` for checkout returns same response
   - Same `provider_event_id` for webhook processes only once
   - Idempotent operations have no side effects on duplicate calls

7. **Webhook Processing Invariant**
   - Webhook processing is idempotent (same event processed once)
   - Webhook can arrive before order creation (out-of-order safe)
   - Payment status updates are atomic within transactions

8. **Transaction Atomicity Invariant**
   - Hold creation: All-or-nothing (lock, check, create, commit)
   - Checkout: All-or-nothing (validate, create order, consume hold, create payment)
   - Webhook processing: All-or-nothing (mark processed, update payment, finalize order)

---

## 🚀 Getting Started

### Prerequisites

- PHP >= 8.2
- Composer
- MySQL >= 5.7 (or MariaDB >= 10.2)
- Node.js and NPM (for frontend assets, optional)

### Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd Flash-Sale
   ```

2. **Install PHP dependencies**
   ```bash
   composer install
   ```

3. **Setup environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Configure database**
   Edit `.env` file:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=flash_sale
   DB_USERNAME=your_username
   DB_PASSWORD=your_password
   ```

5. **Run migrations and seeders**
   ```bash
   php artisan migrate
   php artisan db:seed
   ```

   This will:
   - Create all necessary tables
   - Seed a product with 100 stock units
   - Set sale window (starts 1 minute ago, ends in 24 hours)

6. **Install frontend dependencies (optional)**
   ```bash
   npm install
   npm run build
   ```

---

## 🏃 Running the Application

### Development Server

```bash
php artisan serve
```

The application will be available at:
- **Web UI**: http://127.0.0.1:8000
- **API**: http://127.0.0.1:8000/api

### Using Laravel Sail (Docker)

If you prefer Docker:

```bash
./vendor/bin/sail up -d
```

Access at: http://localhost

### Queue Worker (if using queues)

```bash
php artisan queue:work
```

### Cache Configuration

The system supports multiple cache drivers. Configure in `.env`:

```env
CACHE_DRIVER=redis  # or: database, file, array
```

For Redis:
```env
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

---

## 🧪 Running Tests

### Run All Tests

```bash
php artisan test
```

Or using PHPUnit directly:

```bash
./vendor/bin/phpunit
```

### Run Specific Test Suites

```bash
# Feature tests only
php artisan test --testsuite=Feature

# Unit tests only
php artisan test --testsuite=Unit
```

### Run Specific Test File

```bash
php artisan test tests/Feature/HoldTest.php
```

### Run with Coverage (requires Xdebug)

```bash
php artisan test --coverage
```

### Test Database

Tests use a separate database. Configure in `phpunit.xml`:

```xml
<env name="DB_DATABASE" value="flash_sale_test"/>
```

Or use SQLite in-memory for faster tests:

```xml
<env name="DB_CONNECTION" value="sqlite"/>
<env name="DB_DATABASE" value=":memory:"/>
```

### Important Test Scenarios

The test suite should cover:

1. **Concurrency Tests**
   - Multiple simultaneous hold creation requests
   - Verify no overselling occurs
   - Test lock contention scenarios

2. **Idempotency Tests**
   - Duplicate checkout requests with same idempotency key
   - Duplicate webhook events
   - Verify no duplicate orders/payments

3. **Hold Expiration Tests**
   - Hold expires after TTL
   - Expired holds don't count toward availability
   - Expired holds cannot be used for checkout

4. **Webhook Tests**
   - Webhook arriving before order creation
   - Duplicate webhook processing
   - Payment success and failure scenarios

---

## 📊 Logs and Metrics

### Application Logs

Laravel logs are stored in: `storage/logs/laravel.log`

#### View Logs

**Real-time (using Laravel Pail):**
```bash
php artisan pail
```

**Tail logs (Linux/Mac):**
```bash
tail -f storage/logs/laravel.log
```

**Tail logs (Windows PowerShell):**
```powershell
Get-Content storage/logs/laravel.log -Wait -Tail 50
```

#### Log Levels

The application logs at different levels:

- **INFO**: Successful operations (hold created, order created, webhook processed)
- **WARNING**: Business logic issues (no availability, hold expired, duplicate webhook)
- **ERROR**: System errors (database errors, unexpected exceptions)

#### Structured Logging

Logs include structured data for analysis:

```php
Log::info('Hold created successfully', [
    'hold_id' => $hold->id,
    'product_id' => $productId,
    'user_ref' => $userRef,
    'expires_at' => $hold->expires_at,
    'available_after' => $availableAfter,
]);
```

#### Key Log Events

1. **Hold Operations**
   - `Hold created successfully` - When hold is created
   - `Hold creation failed: no availability` - When stock is exhausted
   - `Hold released` - When hold is manually cancelled
   - `Hold creation failed` - General errors

2. **Checkout Operations**
   - `Order created from hold` - Successful checkout
   - `Checkout failed` - Validation or business logic errors
   - `Idempotent checkout request` - Duplicate request detected

3. **Webhook Operations**
   - `Webhook processed successfully` - Payment confirmed
   - `Webhook already processed` - Duplicate webhook
   - `Webhook processing failed` - Errors in webhook handling
   - `Payment not found for webhook` - Out-of-order webhook

4. **Payment Operations**
   - `Payment intent created` - Payment intent generated
   - `Order finalized after payment` - Stock incremented

### Metrics

#### Database Metrics

Query database directly for metrics:

```sql
-- Total holds created
SELECT COUNT(*) FROM holds;

-- Active holds (not expired, not consumed)
SELECT COUNT(*) FROM holds 
WHERE expires_at > NOW() AND consumed_at IS NULL;

-- Expired holds
SELECT COUNT(*) FROM holds 
WHERE expires_at <= NOW() AND consumed_at IS NULL;

-- Consumed holds (converted to orders)
SELECT COUNT(*) FROM holds WHERE consumed_at IS NOT NULL;

-- Orders by status
SELECT status, COUNT(*) FROM orders GROUP BY status;

-- Payment success rate
SELECT 
    status,
    COUNT(*) as count,
    ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM payments), 2) as percentage
FROM payments 
GROUP BY status;

-- Average time from hold to order
SELECT 
    AVG(TIMESTAMPDIFF(SECOND, h.created_at, o.created_at)) as avg_seconds
FROM orders o
JOIN holds h ON o.hold_id = h.id;
```

#### Application Metrics via Logs

Extract metrics from logs using grep/awk:

**Linux/Mac:**
```bash
# Count hold creations
grep "Hold created successfully" storage/logs/laravel.log | wc -l

# Count failed checkouts
grep "Checkout failed" storage/logs/laravel.log | wc -l

# Count webhook processing
grep "Webhook processed successfully" storage/logs/laravel.log | wc -l
```

**Windows PowerShell:**
```powershell
# Count hold creations
(Select-String -Path storage/logs/laravel.log -Pattern "Hold created successfully").Count

# Count failed checkouts
(Select-String -Path storage/logs/laravel.log -Pattern "Checkout failed").Count
```

#### Cache Metrics

If using Redis, check cache statistics:

```bash
redis-cli INFO stats
```

#### Performance Monitoring

Enable query logging for performance analysis:

```env
DB_LOG_QUERIES=true
```

Queries will be logged to `storage/logs/laravel.log`

### Log Rotation

Laravel automatically rotates logs daily. To configure:

Edit `config/logging.php`:

```php
'daily' => [
    'driver' => 'daily',
    'path' => storage_path('logs/laravel.log'),
    'level' => env('LOG_LEVEL', 'debug'),
    'days' => 14, // Keep logs for 14 days
],
```

### Monitoring Recommendations

For production, consider:

1. **Application Performance Monitoring (APM)**
   - Laravel Telescope (development)
   - New Relic, Datadog, or Sentry (production)

2. **Log Aggregation**
   - ELK Stack (Elasticsearch, Logstash, Kibana)
   - CloudWatch (AWS)
   - Papertrail

3. **Metrics Collection**
   - Prometheus + Grafana
   - Custom metrics endpoint
   - Database query monitoring

---

## 📡 API Documentation

### Base URL
```
http://127.0.0.1:8000/api
```

### Endpoints

#### 1. Get Product Status
```http
GET /api/products/{id}/status
```

**Response:**
```json
{
  "product_id": 1,
  "stock": 100,
  "sold": 0,
  "active_holds": 0,
  "available": 100,
  "sale_window": {
    "starts_at": "2025-11-29T21:54:39.000000Z",
    "ends_at": "2025-11-30T21:55:39.000000Z"
  }
}
```

#### 2. Create Hold
```http
POST /api/holds
Content-Type: application/json

{
  "product_id": 1,
  "user_ref": "user@example.com"
}
```

**Response:**
```json
{
  "hold_id": "77d22eb7-073c-4f30-a3b6-c9cc3a4e1b3c",
  "expires_at": "2025-11-29T23:26:36.000000Z",
  "product_id": 1,
  "available_after": 99
}
```

**Errors:**
- `409 Conflict`: No availability
- `403 Forbidden`: Sale not started/ended

#### 3. Cancel Hold
```http
DELETE /api/holds/{hold_id}
Content-Type: application/json

{
  "user_ref": "user@example.com"
}
```

#### 4. Checkout
```http
POST /api/checkout
Content-Type: application/json
Idempotency-Key: {unique-uuid}

{
  "hold_id": "77d22eb7-073c-4f30-a3b6-c9cc3a4e1b3c",
  "user_ref": "user@example.com",
  "payment_method": "stripe"
}
```

**Response:**
```json
{
  "order_id": "da411371-d75e-41dd-852b-87fbfa4a6d94",
  "payment_client_secret": "pi_lkleRKIUzj6IWkDgv5dIPUn6",
  "redirect_url": null
}
```

#### 5. Payment Webhook
```http
POST /api/webhooks/payment
Content-Type: application/json
X-Provider: stripe

{
  "id": "evt_test123",
  "type": "payment_intent.succeeded",
  "data": {
    "object": {
      "id": "pi_lkleRKIUzj6IWkDgv5dIPUn6",
      "status": "succeeded"
    }
  }
}
```

---

## 🏗️ Architecture

### Technology Stack

- **Framework**: Laravel 12
- **Database**: MySQL (InnoDB)
- **Cache**: Redis/Database/File (configurable)
- **Frontend**: Bootstrap 5.3

### Key Components

1. **Services**
   - `ProductService`: Availability calculations
   - `HoldService`: Hold creation/validation with concurrency control
   - `OrderService`: Checkout with idempotency
   - `PaymentService`: Payment intent and webhook processing

2. **Models**
   - `Product`: Product inventory
   - `Hold`: Temporary reservations
   - `Order`: Customer orders
   - `Payment`: Payment records
   - `IdempotencyKey`: Idempotency tracking
   - `WebhookEventProcessed`: Webhook deduplication

3. **Controllers**
   - API Controllers: RESTful endpoints
   - Web Controllers: UI pages

### Concurrency Strategy

- Pessimistic locking with `SELECT FOR UPDATE`
- Short-lived transactions
- Availability calculated as: `Stock - Sold - Active_Holds`
- Active holds: `expires_at > NOW() AND consumed_at IS NULL`

---

## 📚 Additional Documentation

- [Complete Project Guide](PROJECT_GUIDE.md) - Detailed explanations of concepts
- [Quick Start Guide](QUICK_START.md) - Quick reference
- [Implementation Status](implementation_status.txt) - Development progress

---

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests
5. Submit a pull request

---

## 📄 License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

