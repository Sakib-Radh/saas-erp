<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TenantMigrationsSeeder extends Seeder
{
    public function run(): void
    {
        $database = $this->command->option('database') ?? 'tenant';
        
        // Get all tenant migration files
        $migrationFiles = glob(database_path('migrations/tenant/*.php'));
        
        if (empty($migrationFiles)) {
            // Check main migrations folder for tenant tables
            $migrationFiles = array_filter(glob(database_path('migrations/*.php')), function($file) {
                $filename = basename($file);
                return preg_match('/(products|warehouses|suppliers|customers|inventories|stock_movements|purchases|sales)/', $filename);
            });
        }

        $this->command->info("Running migrations on database: {$database}");
        
        // Run each migration manually for the tenant database
        foreach ($migrationFiles as $file) {
            require_once $file;
            $className = $this->getMigrationClass($file);
            
            if (class_exists($className)) {
                $migration = new $className();
                
                // Check if table already exists
                $tableName = $this->getTableNameFromMigration($file);
                if ($tableName && Schema::connection($database)->hasTable($tableName)) {
                    $this->command->info("  Table {$tableName} already exists, skipping...");
                    continue;
                }
                
                try {
                    $migration->up();
                    $this->command->info("  Migrated: " . basename($file));
                } catch (\Exception $e) {
                    $this->command->error("  Error migrating " . basename($file) . ": " . $e->getMessage());
                }
            }
        }
    }

    protected function getMigrationClass(string $file): string
    {
        $content = file_get_contents($file);
        preg_match('/class\s+(\w+)/', $content, $matches);
        return $matches[1] ?? 'Migration';
    }

    protected function getTableNameFromMigration(string $file): ?string
    {
        $content = file_get_contents($file);
        
        // Look for Schema::create('table_name', ...)
        if (preg_match("/Schema::create\(['\"](\w+)['\"]/", $content, $matches)) {
            return $matches[1];
        }
        
        return null;
    }
}
