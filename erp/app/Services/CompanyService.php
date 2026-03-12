<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CompanyService
{
    /**
     * Create a new company with its own database
     */
    public function createCompany(array $data): Company
    {
        $dbName = 'company_' . Str::random(8);

        // Create the tenant database
        $this->createDatabase($dbName);

        // Create company record in central database
        $company = Company::create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'db_name' => $dbName,
            'timezone' => $data['timezone'] ?? 'UTC',
            'currency' => $data['currency'] ?? 'USD',
            'status' => 'active',
        ]);

        // Run tenant migrations on the new database
        $this->runMigrations($dbName);

        return $company;
    }

    /**
     * Create a new PostgreSQL database
     */
    public function createDatabase(string $dbName): void
    {
        DB::connection('central')->statement("CREATE DATABASE {$dbName}");
    }

    /**
     * Drop a PostgreSQL database
     */
    public function dropDatabase(string $dbName): void
    {
        DB::connection('central')->statement("DROP DATABASE IF EXISTS {$dbName}");
    }

    /**
     * Run migrations on tenant database
     */
    public function runMigrations(string $dbName): void
    {
        // Set the tenant connection to the new database
        config(['database.connections.tenant.database' => $dbName]);

        // Purge and reconnect with new database
        DB::purge('tenant');
        DB::reconnect('tenant');

        // Create schema if not exists
        Schema::connection('tenant')->getConnection()->statement('CREATE SCHEMA IF NOT EXISTS public');

        // Run tenant migrations
        $this->migrateTenantDatabase();
    }

    /**
     * Migrate the tenant database
     */
    protected function migrateTenantDatabase(): void
    {
        $migrationPath = database_path('migrations/tenant');
        
        if (!is_dir($migrationPath)) {
            return;
        }

        $files = glob($migrationPath . '/*.php');
        
        foreach ($files as $file) {
            require_once $file;
            
            $className = $this->getMigrationClassName($file);
            
            if (class_exists($className)) {
                $migration = new $className();
                if (method_exists($migration, 'up')) {
                    $migration->up();
                }
            }
        }
    }

    /**
     * Get migration class name from file
     */
    protected function getMigrationClassName(string $file): string
    {
        $filename = basename($file, '.php');
        return 'App\\Database\\Migrations\\Tenant\\' . Str::studly($filename);
    }

    /**
     * Switch to tenant database
     */
    public function setTenantConnection(Company $company): void
    {
        config(['database.connections.tenant.database' => $company->db_name]);
        
        DB::purge('tenant');
        DB::reconnect('tenant');
    }

    /**
     * Get tenant connection
     */
    public function getTenantConnection(string $dbName): \Illuminate\Database\Connection
    {
        config(['database.connections.tenant.database' => $dbName]);
        
        return DB::connection('tenant');
    }

    /**
     * Check if database exists
     */
    public function databaseExists(string $dbName): bool
    {
        try {
            DB::connection('central')->statement(
                "SELECT 1 FROM pg_database WHERE datname = '{$dbName}'"
            );
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
