# Flash Sale Checkout API

Flash sales with high concurrency, temporary holds, and idempotent payment webhooks.

## Assumptions and Invariants

### Core Invariants

1. **No Overselling**: Stock is never oversold, even under heavy concurrent load. Database row-level locking (`lockForUpdate()`) ensures atomic stock operations.

2. **Hold Expiry**: Holds expire after 2 minutes and automatically release stock back to the product. The expiry process runs every 10 seconds via a scheduled command.

3. **One Hold Per Order**: Each hold can only be used once to create an order. The database enforces this with a unique constraint on `hold_id` in the orders table.

4. **Idempotent Webhooks**: Payment webhooks are processed exactly once per `idempotency_key`, even if received multiple times. The `webhook_attempts` table enforces uniqueness on `idempotency_key`.

5. **Order State Transitions**: Orders can only transition from `pending` → `paid` or `pending` → `cancelled`. Once processed, orders cannot be reprocessed.

6. **Stock Consistency**: Product stock is always accurate. Cache is invalidated immediately after any stock change to prevent stale reads.

## Installation

### Prerequisites

- PHP 8.2+
- Composer
- MySQL 8.0+

### Setup

1. **Clone and install dependencies**:
   ```bash
   composer install
   ```

2. **Configure environment**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Configure database** in `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=flashsale
   DB_USERNAME=your_username
   DB_PASSWORD=your_password
   ```

4. **Run installation command**:
   ```bash
   php artisan project:install
   ```

   This command will:
   - Run database migrations
   - Seed the database with a test product
   - Create storage symlink
   - Clear caches

5. **Start the development server**:
   ```bash
   composer run dev
   ```

   Or manually:
   ```bash
   php artisan serve
   php artisan queue:listen
   ```

## API Endpoints

### 1. Get Product
```
GET /api/products/{id}
```

Returns product details with current available stock.

**Response**:
```json
{
  "id": 1,
  "name": "Flash Sale Product",
  "price": "99.99",
  "stock": 100
}
```

### 2. Create Hold
```
POST /api/holds
Content-Type: application/json

{
  "product_id": 1,
  "quantity": 2
}
```

Creates a temporary hold (reservation) for 2 minutes. Stock is immediately decremented.

**Response**:
```json
{
  "hold_id": 123,
  "expires_at": "2025-12-01T12:02:00.000000Z"
}
```

### 3. Create Order
```
POST /api/orders
Content-Type: application/json

{
  "hold_id": 123
}
```

Creates an order from a valid, unexpired hold. Each hold can only be used once.

**Response**:
```json
{
  "order_id": 456,
  "status": "pending",
  "total_price": "199.98"
}
```

### 4. Payment Webhook
```
POST /api/payments/webhook
Content-Type: application/json

{
  "idempotency_key": "unique-key-123",
  "order_id": 456,
  "status": "success"
}
```

Processes payment result. Idempotent - same `idempotency_key` is processed only once.

## Logging

All application logs are stored in `storage/logs/laravel.log`. You can check this file to debug issues, monitor API activity, and review webhook processing results.

## Running Tests

Run all tests:
```bash
php artisan test
```

### Test Coverage

The test suite includes:

1. **Concurrency Test**: 20 parallel hold requests on stock of 10 - verifies exactly 10 succeed and stock is 0
2. **Hold Expiry**: Verifies expired holds return stock to product
3. **Webhook Idempotency**: Same webhook sent 5 times - verifies only 1 attempt record and order paid once
4. **Webhook Validation**: Verifies webhooks require order to exist before processing

## Background Jobs

### Hold Expiry Command

Runs every 10 seconds to expire old holds and return stock:

```bash
php artisan holds:expire
```

Scheduled in `bootstrap/app.php`:
```php
$schedule->command('holds:expire')->everyTenSeconds();
```

### Queue Workers

Process webhook jobs:
```bash
php artisan queue:work
```