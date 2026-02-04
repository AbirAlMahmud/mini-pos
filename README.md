# Mini SaaS / POS Backend System (API-First)

## Overview
This project is a **multi-tenant POS / inventory management backend system** built with **Laravel 12**.
It is designed as an **API-first**, **secure**, and **scalable** backend suitable for real-world SaaS usage.

Each business (tenant) operates in complete isolation.

---

## Architecture Overview

### API-First
- Stateless REST APIs
- JSON-only responses
- Token-based authentication (Laravel Sanctum)
- Consistent responses via Laravel API Resources

### Multi-Tenancy Strategy
- Shared database with **row-level isolation**
- Every tenant-owned table contains `tenant_id`
- Tenant resolved via HTTP header:

```
X-Tenant-ID: {tenant_id}
```

### Tenant Isolation Layers
1. Tenant Resolution Middleware
2. Explicit tenant filtering in queries
3. Authorization Policies
4. Route-level protection

> Critical workflows (order cancel / restore) explicitly enforce tenant ownership to avoid hidden scope issues.

---

## Authentication & Authorization

### Authentication
- Laravel Sanctum
- Token-based authentication

### Roles
- Owner
- Staff

### Authorization
- Role-Based Access Control using Laravel Policies
- No authorization logic inside controllers

---

## Inventory Management

### Product Attributes
- Name
- SKU (unique per tenant)
- Price
- Stock quantity
- Low stock threshold

SKU uniqueness is enforced per tenant at the database level.

---

## Order Management

### Features
- Multiple products per order
- Accurate stock deduction
- No negative inventory
- Safe order cancellation

### Transactions
- All order operations use database transactions
- Row-level locking (`lockForUpdate`) prevents race conditions

### Order Statuses
- pending
- paid
- cancelled

Cancelling an order restores inventory safely and atomically.

---

## Reporting Module

### Reports
- Daily sales summary
- Top 5 selling products (date range)
- Low stock report

### Performance
- Database-level aggregation
- Optimized joins
- No N+1 queries
- Indexed filtering columns

---

## Performance & Scalability
- Eager loading
- Indexed tenant columns
- Pagination on list endpoints
- Optimized reporting queries

---

## Security
- Sanctum authentication
- Strict tenant isolation
- RBAC via policies
- Form request validation
- Mass assignment protection
- API rate limiting
- Secure error handling

---

## PHPUnit Feature Testing (IMPORTANT)

This project includes **PHPUnit feature tests** to validate **real business rules**, not just HTTP responses.

### Why Feature Tests Matter
The tests ensure:
- Tenant isolation is enforced
- Inventory is deducted correctly on order creation
- Inventory is restored on order cancellation
- One tenant cannot access another tenant’s data

These tests prove the system behaves correctly in production-like scenarios.

---

### Test Database Setup

Create the test database:
```sql
CREATE DATABASE mini_pos_test;
```

Configure `phpunit.xml`:
```xml
<php>
    <env name="APP_ENV" value="testing"/>
    <env name="DB_CONNECTION" value="mysql"/>
    <env name="DB_DATABASE" value="mini_pos_test"/>
    <env name="DB_USERNAME" value="root"/>
    <env name="DB_PASSWORD" value=""/>
</php>
```

Run migrations for testing:
```bash
php artisan migrate --env=testing
```

---

### Running Tests

Run all tests:
```bash
php artisan test
```

Run only POS feature tests:
```bash
php artisan test --filter=PosFeatureTest
```

---

### Covered Test Scenarios
- Owner can create a product
- Order deducts stock correctly
- Cancelling an order restores stock
- Tenant cannot access other tenant products

All feature tests pass successfully.

---

## Tech Stack
- Laravel 12
- PHP 8.3
- MySQL
- Laravel Sanctum
- PHPUnit

---

## Setup Instructions

```bash
git clone https://github.com/your-username/mini-pos
cd mini-pos
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

---

## API Usage

All API requests require headers:

```
X-Tenant-ID: {tenant_id}
Authorization: Bearer {token}
Content-Type: application/json
```

---

## Demo Video
The demo video explains:
- System architecture
- Tenant isolation strategy
- Authentication & RBAC
- Inventory and order workflows
- Reporting features
- Feature test validation

---

## License
For technical evaluation and demonstration purposes.
