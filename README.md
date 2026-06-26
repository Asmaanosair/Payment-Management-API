# Order & Payment Management API

RESTful API for managing orders and payments with extensible payment gateway system.

---

## Quick Start

### Requirements
- Docker & Docker Compose (or Colima for macOS)

### Installation & Setup

```bash
# 1. Start Docker (Colima for macOS users)
colima start

# 2. Build and start containers
docker-compose up -d

# 3. Application is ready at http://localhost:9090
```

That's it! The application is fully configured and ready to use.

### Stop Application
```bash
docker-compose down
```

---

## Postman Collection

### Available Files
- `Order_Payment_API.postman_collection.json` - All API endpoints
- `Order_Payment_API.postman_environment.json` - Environment settings

### Import Instructions
1. Open Postman
2. Import `Order_Payment_API.postman_collection.json`
3. Import `Order_Payment_API.postman_environment.json`
4. Select Environment: "Order Payment API"
5. Start testing

---

## Design Patterns

### Repository Pattern
**Purpose:** Separate business logic from data access layer

```
Controller → Service → Repository → Database
```

**Benefits:**
- Easy to test
- Database-agnostic implementation
- Clean and maintainable code

### Strategy Pattern
**Usage:** Payment Gateways

**Why Strategy Pattern:**
- All payment gateways share the same behavior
- Same interface: `process()`, `getName()`, `getConfig()`
- Easy to add new gateways without modifying existing code

**How to Add a New Payment Gateway:**
1. Create a new class implementing `PaymentGatewayInterface`
2. Register in `PaymentGatewayResolver`
3. Add to `PaymentMethod` enum
4. Done

### Adapter Pattern (Future Use Case)
**When to Use:**
- Integrating payment gateways with different behavior/interface
- Working with incompatible external APIs
- Making legacy systems compatible with current codebase

---

## API Endpoints

### Authentication
```
POST   /api/auth/register    Register new user
POST   /api/auth/login       User login
POST   /api/auth/logout      User logout
```

### Orders
```
POST   /api/orders           Create order
GET    /api/orders           List all orders
GET    /api/orders/{id}      Get order details
PUT    /api/orders/{id}      Update order
DELETE /api/orders/{id}      Delete order
```

### Payments
```
POST   /api/payments/process              Process payment
GET    /api/payments                      List all payments
GET    /api/payments/orders/{orderId}     Get order payments
```

---

## Tech Stack

- Framework: Laravel 12
- PHP: 8.2
- Database: MySQL 8.0
- Authentication: JWT
- Patterns: Repository, Strategy, Service Layer
- Containerization: Docker (PHP-FPM, Nginx, MySQL)

---

## Testing

```bash
# Run all tests
docker exec news_task php artisan test
```

---


