<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Artisan;

class TenantManager
{
    /**
     * Get the current tenant company
     */
    public function getCurrentCompany(): ?Company
    {
        return $this->currentCompany;
    }

    /**
     * Set the current tenant company
     */
    public function setCurrentCompany(?Company $company): self
    {
        $this->currentCompany = $company;
        
        if ($company) {
            $this->connectToTenant($company);
        }
        
        return $this;
    }

    /**
     * Connect to a specific company's database
     */
    public function connectToTenant(Company $company): void
    {
        config([
            'database.connections.tenant.database' => $company->db_name,
        ]);
        
        DB::purge('tenant');
    }

    /**
     * Get the tenant connection
     */
    public function getTenantConnection(): string
    {
        return 'tenant';
    }

    /**
     * Check if we're connected to a tenant
     */
    public function isConnected(): bool
    {
        return $this->currentCompany !== null;
    }

    /**
     * Disconnect from current tenant
     */
    public function disconnect(): void
    {
        $this->currentCompany = null;
        DB::purge('tenant');
    }

    /**
     * Run a callback in a specific tenant context
     */
    public function withTenant(Company $company, callable $callback)
    {
        $previousCompany = $this->currentCompany;
        
        $this->setCurrentCompany($company);
        
        try {
            return $callback($this);
        } finally {
            $this->disconnect();
            
            if ($previousCompany) {
                $this->setCurrentCompany($previousCompany);
            }
        }
    }

    /**
     * Run migrations for a specific tenant
     */
    public function runMigrationsForTenant(Company $company): void
    {
        $this->withTenant($company, function ($tenantManager) {
            \Illuminate\Support\Facades\Artisan::call('migrate', [
                '--database' => 'tenant',
                '--force' => true,
            ]);
        });
    }

    /**
     * Get all tenant database names
     */
    public function getAllTenantDatabases(): array
    {
        $companies = Company::all();
        return $companies->pluck('db_name')->toArray();
    }

    private ?Company $currentCompany = null;
}
