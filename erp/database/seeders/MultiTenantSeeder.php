<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Models\ContactProfile;
use App\Models\Subscription;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class MultiTenantSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('Starting multi-tenant database setup...');
        
        // 1. First run migrations to create all tables in central_db
        $this->command->info('Running migrations on central database...');
        
        // 2. Create tenant databases
        $this->createTenantDatabases();
        
        // 3. Seed central database
        $this->seedCentralDatabase();
        
        // 4. For each company, run migrations and seed tenant data
        $this->setupTenantDatabases();
        
        $this->command->info('Multi-tenant database setup completed!');
    }

    protected function createTenantDatabases(): void
    {
        $this->command->info('Creating tenant databases...');
        
        for ($i = 1; $i <= 10; $i++) {
            $dbName = "company_{$i}_db";
            
            try {
                DB::statement("CREATE DATABASE {$dbName}");
                $this->command->info("  Created database: {$dbName}");
            } catch (\Exception $e) {
                if (str_contains($e->getMessage(), 'already exists')) {
                    $this->command->info("  Database {$dbName} already exists");
                } else {
                    $this->command->error("  Error creating {$dbName}: " . $e->getMessage());
                }
            }
        }
    }

    protected function seedCentralDatabase(): void
    {
        $this->command->info('Seeding central database...');

        // Companies (10 records)
        for ($i = 1; $i <= 10; $i++) {
            Company::create([
                'name' => "Company $i",
                'slug' => "company-$i",
                'db_name' => "company_{$i}_db",
                'timezone' => 'UTC',
                'currency' => 'USD',
                'status' => 'active',
            ]);
        }

        // Roles (10 records)
        $roleNames = ['Super Admin', 'Admin', 'Manager', 'Accountant', 'Sales Manager', 
                      'Purchase Manager', 'Warehouse Manager', 'Sales Rep', 'Purchase Rep', 'Viewer'];
        for ($i = 0; $i < 10; $i++) {
            Role::create([
                'name' => $roleNames[$i],
                'description' => "Role for {$roleNames[$i]}",
                'permissions' => json_encode(['read', 'write', 'delete']),
            ]);
        }

        // Users (10 records)
        for ($i = 1; $i <= 10; $i++) {
            User::create([
                'company_id' => $i,
                'name' => "User $i",
                'email' => "user$i@example.com",
                'password' => Hash::make('password'),
                'role_id' => $i,
            ]);
        }

        // Contact Profiles (10 records)
        $cities = ['New York', 'Los Angeles', 'Chicago', 'Houston', 'Phoenix', 
                    'Philadelphia', 'San Antonio', 'San Diego', 'Dallas', 'San Jose'];
        for ($i = 1; $i <= 10; $i++) {
            ContactProfile::create([
                'company_id' => $i,
                'phone' => "+1-555-" . str_pad($i + 999, 4, '0', STR_PAD_LEFT),
                'address' => $i * 100 . " Main Street",
                'city' => $cities[$i - 1],
                'state' => 'NY',
                'country' => 'USA',
                'postal_code' => str_pad($i + 9999, 5, '0', STR_PAD_LEFT),
                'tax_id' => "TAX-" . str_pad($i, 6, '0', STR_PAD_LEFT),
                'vat_number' => "VAT-" . str_pad($i, 8, '0', STR_PAD_LEFT),
            ]);
        }

        // Subscriptions (10 records)
        $plans = ['Basic', 'Standard', 'Professional', 'Enterprise', 'Premium',
                  'Starter', 'Growth', 'Business', 'Corporate', 'Ultimate'];
        for ($i = 1; $i <= 10; $i++) {
            Subscription::create([
                'company_id' => $i,
                'plan_name' => $plans[$i - 1],
                'price' => $i * 29.99,
                'billing_cycle' => $i % 2 === 0 ? 'monthly' : 'yearly',
                'starts_at' => now()->subDays(rand(1, 30)),
                'ends_at' => now()->addDays(rand(30, 365)),
                'status' => $i <= 8 ? 'active' : 'trial',
                'features' => json_encode(['feature1', 'feature2', 'feature3']),
            ]);
        }

        $this->command->info('Central database seeded successfully!');
    }

    protected function setupTenantDatabases(): void
    {
        $companies = Company::all();
        
        foreach ($companies as $company) {
            $this->command->info("Setting up {$company->db_name}...");
            
            // Connect to tenant database
            config(['database.connections.tenant.database' => $company->db_name]);
            DB::purge('tenant');
            
            // Run migrations
            $this->runMigrations($company->db_name);
            
            // Seed data
            $this->seedTenantData($company->db_name);
            
            $this->command->info("  {$company->db_name} setup complete!");
        }
    }

    protected function runMigrations(string $database): void
    {
        $this->command->info("  Running migrations on {$database}...");
        
        // Create tables directly using Schema builder with tenant connection
        $schema = \Illuminate\Support\Facades\Schema::connection('tenant');
        
        // Products table
        if (!$schema->hasTable('products')) {
            $schema->create('products', function ($table) {
                $table->id();
                $table->string('sku')->unique();
                $table->string('name');
                $table->text('description')->nullable();
                $table->string('category')->nullable();
                $table->string('unit')->nullable();
                $table->decimal('cost_price', 12, 2)->default(0);
                $table->decimal('selling_price', 12, 2)->default(0);
                $table->decimal('min_stock_level', 12, 2)->default(0);
                $table->decimal('max_stock_level', 12, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
            $this->command->info("    Created products table");
        }
        
        // Warehouses table
        if (!$schema->hasTable('warehouses')) {
            $schema->create('warehouses', function ($table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->text('address')->nullable();
                $table->string('city')->nullable();
                $table->string('state')->nullable();
                $table->string('country')->nullable();
                $table->string('postal_code')->nullable();
                $table->string('phone')->nullable();
                $table->boolean('is_active')->default(true);
                $table->boolean('is_primary')->default(false);
                $table->timestamps();
            });
            $this->command->info("    Created warehouses table");
        }
        
        // Suppliers table (from purchases migration)
        if (!$schema->hasTable('suppliers')) {
            $schema->create('suppliers', function ($table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->text('address')->nullable();
                $table->string('city')->nullable();
                $table->string('state')->nullable();
                $table->string('country')->nullable();
                $table->string('postal_code')->nullable();
                $table->string('tax_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
            $this->command->info("    Created suppliers table");
        }
        
        // Customers table (from purchases migration)
        if (!$schema->hasTable('customers')) {
            $schema->create('customers', function ($table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('name');
                $table->string('email')->nullable();
                $table->string('phone')->nullable();
                $table->text('address')->nullable();
                $table->string('city')->nullable();
                $table->string('state')->nullable();
                $table->string('country')->nullable();
                $table->string('postal_code')->nullable();
                $table->string('tax_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
            $this->command->info("    Created customers table");
        }
        
        // Inventories table
        if (!$schema->hasTable('inventories')) {
            $schema->create('inventories', function ($table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
                $table->foreignId('warehouse_id')->constrained('warehouses')->onDelete('cascade');
                $table->decimal('quantity', 12, 2)->default(0);
                $table->decimal('reserved_quantity', 12, 2)->default(0);
                $table->decimal('available_quantity', 12, 2)->default(0);
                $table->timestamps();
                $table->unique(['product_id', 'warehouse_id']);
            });
            $this->command->info("    Created inventories table");
        }
        
        // Stock movements table
        if (!$schema->hasTable('stock_movements')) {
            $schema->create('stock_movements', function ($table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
                $table->foreignId('warehouse_id')->constrained('warehouses')->onDelete('cascade');
                $table->enum('type', ['purchase', 'sale', 'transfer', 'adjustment', 'return']);
                $table->decimal('quantity', 12, 2);
                $table->decimal('previous_quantity', 12, 2)->default(0);
                $table->decimal('new_quantity', 12, 2)->default(0);
                $table->foreignId('reference_id')->nullable();
                $table->string('reference_type')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
            $this->command->info("    Created stock_movements table");
        }
        
        // Purchases table
        if (!$schema->hasTable('purchases')) {
            $schema->create('purchases', function ($table) {
                $table->id();
                $table->string('purchase_number')->unique();
                $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->onDelete('set null');
                $table->foreignId('warehouse_id')->constrained('warehouses')->onDelete('cascade');
                $table->date('purchase_date');
                $table->date('expected_date')->nullable();
                $table->decimal('subtotal', 12, 2)->default(0);
                $table->decimal('tax_amount', 12, 2)->default(0);
                $table->decimal('discount_amount', 12, 2)->default(0);
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->enum('status', ['pending', 'ordered', 'received', 'cancelled'])->default('pending');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
            $this->command->info("    Created purchases table");
        }
        
        // Sales table
        if (!$schema->hasTable('sales')) {
            $schema->create('sales', function ($table) {
                $table->id();
                $table->string('sale_number')->unique();
                $table->foreignId('customer_id')->nullable()->constrained('customers')->onDelete('set null');
                $table->foreignId('warehouse_id')->constrained('warehouses')->onDelete('cascade');
                $table->date('sale_date');
                $table->decimal('subtotal', 12, 2)->default(0);
                $table->decimal('tax_amount', 12, 2)->default(0);
                $table->decimal('discount_amount', 12, 2)->default(0);
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->enum('status', ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'])->default('pending');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
            $this->command->info("    Created sales table");
        }
        
        $this->command->info("  Migrations complete for {$database}");
    }

    protected function seedTenantData(string $database): void
    {
        $this->command->info("  Seeding {$database}...");
        
        $cities = ['New York', 'Los Angeles', 'Chicago', 'Houston', 'Phoenix', 
                   'Philadelphia', 'San Antonio', 'San Diego', 'Dallas', 'San Jose'];
        
        // Products (10 records)
        $productNames = ['Laptop', 'Mouse', 'Keyboard', 'Monitor', 'Headphones',
                         'Webcam', 'USB Cable', 'Power Bank', 'SSD', 'RAM'];
        $productIds = [];
        for ($i = 1; $i <= 10; $i++) {
            $productIds[] = DB::connection('tenant')->table('products')->insertGetId([
                'sku' => 'SKU-' . str_pad($i, 5, '0', STR_PAD_LEFT),
                'name' => $productNames[$i - 1],
                'description' => "High quality {$productNames[$i - 1]}",
                'category' => 'Electronics',
                'unit' => 'piece',
                'cost_price' => $i * 10.00,
                'selling_price' => $i * 15.00,
                'min_stock_level' => 10,
                'max_stock_level' => 1000,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Warehouses (10 records)
        $warehouseNames = ['Main Warehouse', 'North Warehouse', 'South Warehouse', 'East Warehouse', 'West Warehouse',
                           'Central Warehouse', 'Distribution Center', 'Storage Unit 1', 'Storage Unit 2', 'Storage Unit 3'];
        $warehouseIds = [];
        for ($i = 1; $i <= 10; $i++) {
            $warehouseIds[] = DB::connection('tenant')->table('warehouses')->insertGetId([
                'code' => 'WH-' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'name' => $warehouseNames[$i - 1],
                'address' => $i * 50 . " Warehouse Ave",
                'city' => $cities[$i - 1],
                'state' => 'CA',
                'country' => 'USA',
                'postal_code' => str_pad($i + 89999, 5, '0', STR_PAD_LEFT),
                'phone' => "+1-555-" . str_pad($i + 1999, 4, '0', STR_PAD_LEFT),
                'is_active' => true,
                'is_primary' => $i === 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Suppliers (10 records)
        for ($i = 1; $i <= 10; $i++) {
            DB::connection('tenant')->table('suppliers')->insert([
                'code' => 'SUP-' . str_pad($i, 3, '0', STR_PAD_LEFT),
                'name' => "Supplier $i",
                'email' => "supplier$i@{$database}.com",
                'phone' => "+1-555-" . str_pad($i + 2999, 4, '0', STR_PAD_LEFT),
                'address' => "$i Supplier Street",
                'city' => $cities[$i - 1],
                'state' => 'CA',
                'country' => 'USA',
                'postal_code' => str_pad($i + 79999, 5, '0', STR_PAD_LEFT),
                'tax_id' => "TAX-SUP-" . str_pad($i, 4, '0', STR_PAD_LEFT),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Customers (10 records)
        for ($i = 1; $i <= 10; $i++) {
            DB::connection('tenant')->table('customers')->insert([
                'code' => 'CUST-' . str_pad($i, 4, '0', STR_PAD_LEFT),
                'name' => "Customer $i",
                'email' => "customer$i@{$database}.com",
                'phone' => "+1-555-" . str_pad($i + 3999, 4, '0', STR_PAD_LEFT),
                'address' => "$i Customer Ave",
                'city' => $cities[$i - 1],
                'state' => 'CA',
                'country' => 'USA',
                'postal_code' => str_pad($i + 69999, 5, '0', STR_PAD_LEFT),
                'tax_id' => "TAX-CUST-" . str_pad($i, 4, '0', STR_PAD_LEFT),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Inventories (10 records)
        for ($i = 1; $i <= 10; $i++) {
            DB::connection('tenant')->table('inventories')->insert([
                'product_id' => $productIds[$i - 1],
                'warehouse_id' => $warehouseIds[$i - 1],
                'quantity' => $i * 100,
                'reserved_quantity' => ($i - 1) * 10,
                'available_quantity' => $i * 100 - (($i - 1) * 10),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Stock Movements (10 records)
        $movementTypes = ['purchase', 'sale', 'transfer', 'adjustment', 'return'];
        for ($i = 1; $i <= 10; $i++) {
            DB::connection('tenant')->table('stock_movements')->insert([
                'product_id' => $productIds[$i - 1],
                'warehouse_id' => $warehouseIds[$i - 1],
                'type' => $movementTypes[($i - 1) % 5],
                'quantity' => $i * 10,
                'previous_quantity' => $i * 50,
                'new_quantity' => $i * 60,
                'reference_id' => $i,
                'reference_type' => 'App\\Models\\Purchase',
                'notes' => "Stock movement note $i",
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Purchases (10 records)
        for ($i = 1; $i <= 10; $i++) {
            DB::connection('tenant')->table('purchases')->insert([
                'purchase_number' => 'PO-' . str_pad($i, 6, '0', STR_PAD_LEFT),
                'supplier_id' => $i,
                'warehouse_id' => $warehouseIds[($i - 1) % 10],
                'purchase_date' => now()->subDays(rand(1, 30)),
                'expected_date' => now()->addDays(rand(1, 14)),
                'subtotal' => $i * 100.00,
                'tax_amount' => $i * 10.00,
                'discount_amount' => $i * 5.00,
                'total_amount' => $i * 105.00,
                'status' => $i <= 7 ? 'received' : 'pending',
                'notes' => "Purchase note $i",
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Sales (10 records)
        for ($i = 1; $i <= 10; $i++) {
            DB::connection('tenant')->table('sales')->insert([
                'sale_number' => 'SO-' . str_pad($i, 6, '0', STR_PAD_LEFT),
                'customer_id' => $i,
                'warehouse_id' => $warehouseIds[($i - 1) % 10],
                'sale_date' => now()->subDays(rand(1, 30)),
                'subtotal' => $i * 150.00,
                'tax_amount' => $i * 15.00,
                'discount_amount' => $i * 7.50,
                'total_amount' => $i * 157.50,
                'status' => $i <= 6 ? 'delivered' : 'pending',
                'notes' => "Sale note $i",
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command->info("    Seeded products, warehouses, suppliers, customers, inventories, stock movements, purchases, and sales");
    }
}
