# Inventory Reservation Engine

A robust inventory management and reservation system built with **Laravel 12**, designed to handle the complete order fulfillment lifecycle — from stock management to delivery confirmation.

## 📊 Database Schema

[![DB Diagram](https://img.shields.io/badge/DB_Diagram-View_Schema-blue?style=for-the-badge)](https://dbdiagram.io/d/Inventory-Reservation-Engine-6a64a58ec3a90dd98db3ea0a)

> Schema source file: [`schema.dbml`](schema.dbml)

## 🏗️ Architecture

```
Controller → FormRequest → Service → Repository → Model
```

- **Controllers**: Handle HTTP requests and responses
- **FormRequests**: Validate incoming data
- **Services**: Business logic layer
- **Repositories**: Data access layer (Interface-bound via Service Provider)
- **Models**: Eloquent ORM with enums and relationships

## 📦 Features

| Feature | Description |
|---------|-------------|
| **Add Stock** | Add inventory to any warehouse |
| **Transfer Stock** | Move stock between warehouses |
| **Reserve Inventory** | Reserve stock for orders (with expiry) |
| **Release Reservation** | Partial or full release of reserved stock |
| **Create Shipment** | Pick reserved items for shipment |
| **Process Shipment** | Pack → Ship via shipping provider |
| **Delivery Webhook** | Receive delivery confirmation from carriers |
| **Expire Reservations** | Auto-release expired reservations (cron) |
| **Process Pending Shipments** | Auto-process pending shipments (cron) |

## 🔄 Inventory Bucket Flow

```
┌───────────┐    Reserve     ┌──────────┐    Pick      ┌────────┐
│ AVAILABLE ├───────────────►│ RESERVED ├──────────────►│ PICKED │
│           │◄───────────────┤          │               │        │
└───────────┘    Release     └──────────┘               └───┬────┘
                                                            │ Pack
                                                        ┌───▼────┐
                                                        │ PACKED │
                                                        └───┬────┘
                                                            │ Ship
                                                        ┌───▼─────┐
                                                        │ SHIPPED │
                                                        └───┬─────┘
                                                            │ Deliver
                                                       ┌────▼──────┐
                                                       │ DELIVERED │
                                                       └───────────┘
```

## 🔑 Idempotency

All write operations use **idempotency keys** to prevent duplicate processing:

### How It Works

1. Client sends `X-Idempotency-Key` header with POST requests
2. `IdempotencyMiddleware` checks if this key was already processed
3. If duplicate → returns cached response (no side effects)
4. If new → processes request and caches the response

### Where It's Used

| Endpoint | Idempotency Method |
|----------|-------------------|
| `POST /api/inventory/add-stock` | `X-Idempotency-Key` header |
| `POST /api/inventory/transfer` | `X-Idempotency-Key` header |
| `POST /api/reservations` | `X-Idempotency-Key` header |
| `POST /api/reservations/{uuid}/release` | UUID + status check (natural idempotency) |
| `POST /api/shipments` | `X-Idempotency-Key` header |
| `POST /api/shipments/{uuid}/process` | UUID + status check (natural idempotency) |
| `POST /api/webhooks/delivery` | `event_id` uniqueness in `webhook_logs` |

### Internal Idempotency

Inventory movements use composite idempotency keys to prevent duplicate bucket operations:

```
pick:{shipment_uuid}:item:{order_item_id}
pack:{shipment_uuid}:item:{shipment_item_id}
ship:{shipment_uuid}:item:{shipment_item_id}
deliver:{shipment_uuid}:item:{shipment_item_id}
expire:{reservation_uuid}
```

## 🌿 Git Flow

```
main ← production-ready code
  └── develop ← integration branch
        ├── feature/add-stock
        ├── feature/transfer-stock
        ├── feature/reserve-inventory
        ├── feature/release-reservation
        ├── feature/create-shipment
        ├── feature/process-shipment
        ├── feature/delivery-webhook
        ├── feature/jobs-commands
        ├── feature/tests
        └── fix/reservation-and-release
```

### Branch Naming

| Type | Pattern | Example |
|------|---------|---------|
| Feature | `feature/{name}` | `feature/create-shipment` |
| Bugfix | `fix/{name}` | `fix/reservation-and-release` |
| Hotfix | `hotfix/{name}` | `hotfix/critical-bug` |

### Workflow

1. Create feature branch from `develop`
2. Implement and test
3. Merge into `develop`
4. When stable → merge `develop` into `main`

## 📡 API Endpoints

### Inventory

```
POST   /api/inventory/add-stock              # Add stock (X-Idempotency-Key required)
POST   /api/inventory/transfer               # Transfer between warehouses
GET    /api/inventory/products               # List all products with inventory
GET    /api/inventory/warehouses             # List all warehouses with inventory
GET    /api/inventory/product/{id}           # Inventory by product
GET    /api/inventory/warehouse/{id}         # Inventory by warehouse
```

### Reservations

```
POST   /api/reservations                     # Reserve inventory for order
POST   /api/reservations/{uuid}/release      # Release reservation (partial/full)
```

### Shipments

```
POST   /api/shipments                        # Create shipment (pick items)
POST   /api/shipments/{uuid}/process         # Process shipment (pack → ship)
```

### Webhooks

```
POST   /api/webhooks/delivery                # Delivery confirmation from carrier
```

## ⏰ Scheduled Tasks

| Command | Schedule | Description |
|---------|----------|-------------|
| `reservations:expire` | Every 10 minutes | Releases expired reservations back to available |
| `shipments:process` | Every 15 minutes | Processes pending shipments |

### Setup Cron (Production)

```bash
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

## 🧪 Testing

```bash
# Run all tests
php artisan test

# Run specific test
php artisan test --filter=ReservationTest
```

### Test Coverage

| Test | Assertions |
|------|-----------|
| AddStockTest | Create, increment, idempotency |
| TransferStockTest | Stock movement between warehouses |
| ReservationTest | Reserve, partial release, full release, idempotency |
| ShipmentTest | Create shipment, process shipment |
| WebhookTest | Delivery webhook, duplicate prevention |
| ExpireReservationTest | Cron expiration of reservations |

**Total: 15 tests, 37 assertions**

## 🚀 Getting Started

### Prerequisites

- PHP 8.2+
- Composer
- MySQL 8.0+

### Installation

```bash
git clone https://github.com/AhmedAwadx1/inventory-reservation-engine.git
cd inventory-reservation-engine
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

### Seed Data

The seeder creates:
- **3 Warehouses**: Cairo, Alexandria, Assiut
- **4 Products**: Laptop, Monitor, Keyboard, Mouse
- **Inventory**: Stock distributed across warehouses
- **3 Orders**: With order items for testing

## 📂 Project Structure

```
app/
├── Console/Commands/          # Artisan commands
├── Contracts/
│   ├── Repositories/          # Repository interfaces
│   └── ShippingProviderInterface.php
├── DTOs/                      # Data Transfer Objects
├── Enums/                     # Status enums with labels
├── Exceptions/                # Custom exceptions
├── Http/
│   ├── Controllers/Api/       # API controllers
│   ├── Middleware/             # Idempotency middleware
│   ├── Requests/              # Form requests (validation)
│   └── Resources/             # API resources
├── Jobs/                      # Queue jobs
├── Models/                    # Eloquent models
├── Providers/                 # Service providers
├── Repositories/              # Repository implementations
└── Services/
    ├── Inventory/             # InventoryService
    ├── Reservation/           # ReservationService
    ├── Shipment/              # ShipmentService
    ├── Shipping/              # MockShippingProvider
    └── Webhook/               # WebhookService
```

## 🛡️ Key Design Decisions

1. **Repository Pattern**: All database access goes through repository interfaces, making it easy to swap implementations
2. **Bucket-based Inventory**: Stock moves through buckets (Available → Reserved → Picked → Packed → Shipped → Delivered) with full audit trail
3. **Idempotency at Every Level**: From HTTP middleware to internal movement keys
4. **Mock Shipping Provider**: Implements `ShippingProviderInterface` — swap with real provider (OTO, Aramex, etc.) by changing the binding
5. **Event-driven Movements**: Every inventory change creates a movement record for audit

## 📄 License

This project is open-sourced software.
