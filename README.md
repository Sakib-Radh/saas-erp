# SAAS ERP System

A multi-tenant Enterprise Resource Planning (ERP) system built with Laravel, featuring comprehensive business management capabilities including inventory, sales, purchases, and warehouse management.

![Laravel](https://img.shields.io/badge/Laravel-11.x-red)
![PHP](https://img.shields.io/badge/PHP-8.2+-blue)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16-blue)
![Docker](https://img.shields.io/badge/Docker-Ready-blue)

## Features

### Multi-Tenant Architecture
- **Central Database**: Handles companies, users, roles, and subscriptions
- **Tenant Databases**: Isolated databases for each company's data
- **Tenant Middleware**: Automatic tenant detection and routing

### Core Modules

| Module | Description |
|--------|-------------|
| **Products** | Manage product catalog with SKU, name, description, price |
| **Warehouses** | Multiple warehouse locations support |
| **Inventory** | Real-time stock tracking across warehouses |
| **Stock Movements** | Track inventory changes (in/out transfers) |
| **Customers** | Customer relationship management |
| **Suppliers** | Supplier/vendor management |
| **Purchases** | Purchase orders and supplier transactions |
| **Sales** | Sales orders and customer transactions |
| **Companies** | Multi-company support with subscriptions |
| **Users & Roles** | Role-based access control |

### API Endpoints

```
Authentication:
POST   /api/auth/register    - Register new user
POST   /api/auth/login        - User login
GET    /api/central/me       - Get current user
POST   /api/central/logout   - User logout

Companies:
GET    /api/companies        - List all companies
GET    /api/companies/{id}   - Get company details

Products:
GET    /api/products         - List products
POST   /api/products         - Create product
GET    /api/products/{id}    - Get product
PUT    /api/products/{id}    - Update product
DELETE /api/products/{id}    - Delete product

Warehouses:
GET    /api/warehouses       - List warehouses
POST   /api/warehouses       - Create warehouse
GET    /api/warehouses/{id}  - Get warehouse
PUT    /api/warehouses/{id}  - Update warehouse
DELETE /api/warehouses/{id}  - Delete warehouse

Inventories:
GET    /api/inventories      - List inventories
GET    /api/inventories/{id} - Get inventory details

Customers:
GET    /api/customers        - List customers
POST   /api/customers        - Create customer
GET    /api/customers/{id}   - Get customer
PUT    /api/customers/{id}   - Update customer
DELETE /api/customers/{id}   - Delete customer

Suppliers:
GET    /api/suppliers        - List suppliers
POST   /api/suppliers        - Create supplier
GET    /api/suppliers/{id}   - Get supplier
PUT    /api/suppliers/{id}   - Update supplier
DELETE /api/suppliers/{id}   - Delete supplier

Purchases:
GET    /api/purchases        - List purchases
POST   /api/purchases        - Create purchase
GET    /api/purchases/{id}   - Get purchase
PUT    /api/purchases/{id}   - Update purchase
DELETE /api/purchases/{id}   - Delete purchase

Sales:
GET    /api/sales            - List sales
POST   /api/sales            - Create sale
GET    /api/sales/{id}       - Get sale
PUT    /api/sales/{id}       - Update sale
DELETE /api/sales/{id}       - Delete sale
```

## Technology Stack

- **Backend**: Laravel 11.x
- **Database**: PostgreSQL 16
- **Server**: PHP-FPM 8.2+
- **Web Server**: Nginx
- **Containerization**: Docker & Docker Compose

## Project Structure

```
SAAS ERP/
├── docker/
│   ├── nginx.conf           # Nginx configuration
│   └── init-tenant-databases.sql  # Tenant DB initialization
├── docker-compose.yml       # Docker compose configuration
├── Dockerfile               # PHP-FPM Docker image
├── erp/                     # Laravel application
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/  # API Controllers
│   │   │   └── Middleware/       # Tenant middleware
│   │   ├── Models/         # Eloquent models
│   │   ├── Providers/      # Service providers
│   │   └── Services/       # Business logic (TenantManager)
│   ├── config/             # Laravel configuration
│   ├── database/
│   │   ├── migrations/     # Central migrations
│   │   │   └── tenant/     # Tenant migrations
│   │   └── seeders/        # Database seeders
│   ├── routes/
│   │   └── api.php         # API routes
│   └── .env                # Environment configuration
└── README.md
```

## Getting Started

### Prerequisites

- Docker and Docker Compose
- Git
- PostgreSQL client (optional, for database access)

### Installation

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd "SAAS ERP"
   ```

2. **Start Docker containers**
   ```bash
   docker-compose up -d
   ```

3. **Access the application**
   - Application: http://localhost:8090
   - PGAdmin: http://localhost:5050 (admin@admin.com / admin)

4. **Install Laravel dependencies**
   ```bash
   docker-compose exec app composer install
   ```

5. **Generate application key**
   ```bash
   docker-compose exec app php artisan key:generate
   ```

6. **Run migrations**
   ```bash
   docker-compose exec app php artisan migrate
   ```

7. **Seed the database**
   ```bash
   docker-compose exec app php artisan db:seed
   ```

### Docker Services

| Service | Port | Description |
|---------|------|-------------|
| App (PHP-FPM) | - | Laravel application |
| Nginx | 8090 | Web server |
| PostgreSQL | 5433 | Database server |
| PGAdmin | 5050 | Database management |

## Database Configuration

### Central Database
- **Database**: `central_db`
- **Host**: `postgres`
- **Port**: `5432`
- **User**: `postgres`
- **Password**: `postgres`

### Tenant Databases
Each company gets its own isolated database in PostgreSQL.

## Environment Variables

Configure your `.env` file in the `erp/` directory:

```env
APP_NAME="SAAS ERP"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8090

DB_CONNECTION=pgsql
DB_HOST=postgres
DB_PORT=5432
DB_DATABASE=central_db
DB_USERNAME=postgres
DB_PASSWORD=postgres

TENANT_DB_HOST=postgres
TENANT_DB_PORT=5432
TENANT_DB_USERNAME=postgres
TENANT_DB_PASSWORD=postgres
```

## Development

### Running Commands

```bash
# Run Laravel artisan commands
docker-compose exec app php artisan <command>

# Run Composer
docker-compose exec app composer <command>

# View logs
docker-compose logs -f app
docker-compose logs -f nginx
```

### Stopping Services

```bash
docker-compose down
```

## API Testing

Import the Postman collection from `erp/SAAS-ERP-API-Collection.json` to test the API endpoints.

## Contributing

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## License

This project is licensed under the MIT License.

## Author

- **Sakib-Radh** - https://github.com/Sakib-Radh

## Acknowledgments

- Laravel Framework
- PostgreSQL
- Docker
