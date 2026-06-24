# Tile API

REST + SOAP service for tile price parsing and order management.

## Stack

- PHP 8.3 / Laravel 11
- MySQL 8.0
- Manticore Search
- Docker / docker-compose

---

## Quick Start

```bash
cp .env.example .env
make up
make migrate
```

App runs at `http://localhost:8000` (configurable via `APP_PORT` in `.env`).

---

## Environment Variables

| Variable              | Default     | Description                         |
|-----------------------|-------------|-------------------------------------|
| `APP_PORT`            | `8000`      | Port the API listens on             |
| `DB_DATABASE`         | `tile`      | MySQL database name                 |
| `DB_USERNAME`         | `tile`      | MySQL user                          |
| `DB_PASSWORD`         | `secret`    | MySQL password                      |
| `DB_EXPOSE_PORT`      | `3307`      | MySQL port exposed to host          |
| `MANTICORE_HTTP_PORT` | `9308`      | Manticore HTTP port                 |
| `MANTICORE_MYSQL_PORT`| `9306`      | Manticore MySQL protocol port       |

---

## API Reference

### Endpoint 1 — Get tile price

**GET** `/api/price`

Fetches the price of a specific tile article from tile.expert.

**Query parameters:**

| Parameter    | Required | Example                              |
|--------------|----------|--------------------------------------|
| `factory`    | yes      | `marca-corona`                       |
| `collection` | yes      | `arteseta`                           |
| `article`    | yes      | `k263-arteseta-camoscio-s000628660`  |

**Example request:**
```
GET /api/price?factory=marca-corona&collection=arteseta&article=k263-arteseta-camoscio-s000628660
```

**200 Response:**
```json
{
    "price": 59.99,
    "factory": "marca-corona",
    "collection": "arteseta",
    "article": "k263-arteseta-camoscio-s000628660"
}
```

**Error responses:** `404` price not found, `422` missing params, `502` upstream error.

---

### Endpoint 2 — Order statistics with grouping

**GET** `/api/orders/stats`

Returns order counts grouped by day, month, or year with pagination.

**Query parameters:**

| Parameter  | Required | Default | Description              |
|------------|----------|---------|--------------------------|
| `group_by` | yes      | —       | `day`, `month`, or `year`|
| `page`     | no       | `1`     | Page number              |
| `per_page` | no       | `15`    | Results per page (max 100)|

**Example request:**
```
GET /api/orders/stats?group_by=month&page=1&per_page=10
```

**200 Response:**
```json
{
    "page": 1,
    "per_page": 10,
    "total": 24,
    "pages": 3,
    "group_by": "month",
    "data": [
        { "period": "2024-03", "total": 12 },
        { "period": "2024-02", "total": 8 }
    ]
}
```

---

### Endpoint 3 — Create order via SOAP

**POST** `/api/soap`

Content-Type: `text/xml`

**Example request body:**
```xml
<?xml version="1.0" encoding="UTF-8"?>
<soap:Envelope
    xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"
    xmlns:tns="http://tile.expert/orders">
    <soap:Body>
        <tns:CreateOrder>
            <tns:name>Order #1</tns:name>
            <tns:email>client@example.com</tns:email>
            <tns:locale>en</tns:locale>
            <tns:currency>EUR</tns:currency>
            <tns:measure>m</tns:measure>
            <tns:pay_type>1</tns:pay_type>
        </tns:CreateOrder>
    </soap:Body>
</soap:Envelope>
```

**Response:**
```xml
<soap:Envelope ...>
    <soap:Body>
        <tns:CreateOrderResponse>
            <tns:id>42</tns:id>
            <tns:hash>abc123...</tns:hash>
            <tns:status>created</tns:status>
        </tns:CreateOrderResponse>
    </soap:Body>
</soap:Envelope>
```

**WSDL:** `GET /api/soap`

---

### Endpoint 4 — Get single order

**GET** `/api/orders/{id}`

**Example request:**
```
GET /api/orders/42
```

**200 Response:**
```json
{
    "id": 42,
    "hash": "abc123...",
    "name": "Order #1",
    "email": "client@example.com",
    "status": 1,
    "currency": "EUR",
    "create_date": "2024-03-01T10:00:00",
    "articles": []
}
```

**Error responses:** `404` not found.

---

### Search (Manticore)

**GET** `/api/orders/search`

Full-text search across orders using Manticore Search.

**Query parameters:**

| Parameter  | Required | Default | Description          |
|------------|----------|---------|----------------------|
| `q`        | yes      | —       | Search query (min 2) |
| `page`     | no       | `1`     | Page number          |
| `per_page` | no       | `15`    | Results per page     |

**Example request:**
```
GET /api/orders/search?q=corona&page=1&per_page=10
```

**200 Response:**
```json
{
    "page": 1,
    "per_page": 10,
    "query": "corona",
    "data": [
        { "id": 1, "name": "Marca Corona order", "email": "...", "status": 1 }
    ]
}
```

---

## Running Tests

```bash
make test
```

Or directly inside the container:
```bash
docker-compose exec app php artisan test
```

---

## Database Schema Improvements

See `database/improved_schema.sql` for the improved schema with detailed comments on every change made and why.

Key improvements:
- Extracted address fields into a separate `addresses` table
- Extracted manager fields into a `managers` table
- Added FK constraints with proper `ON DELETE` behavior
- Added UNIQUE constraints on `hash` and `token`
- Replaced raw `int` status and pay_type with FK-referenced lookup tables
- Changed `delivery` + `delivery_price_euro` to a single `delivery_amount` + `delivery_currency`
- Converted `warehouse_data` and `bank_details` from `longtext` to `JSON`
- Added `deleted_at` for soft deletes
- Used `DECIMAL` instead of `DOUBLE` for monetary values
- Added proper `created_at` / `updated_at` with `ON UPDATE CURRENT_TIMESTAMP`
