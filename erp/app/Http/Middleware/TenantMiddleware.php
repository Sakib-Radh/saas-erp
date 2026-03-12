<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Services\CompanyService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class TenantMiddleware
{
    protected CompanyService $companyService;

    public function __construct(CompanyService $companyService)
    {
        $this->companyService = $companyService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip for central routes
        if ($this->isCentralRoute($request)) {
            return $next($request);
        }

        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        $user = Auth::user();
        
        // Check if user has a company
        if (!$user->company_id) {
            return response()->json(['error' => 'User does not belong to any company'], 403);
        }

        // Get company from central database
        $company = Company::on('central')->find($user->company_id);

        if (!$company) {
            return response()->json(['error' => 'Company not found'], 404);
        }

        // Check if company is active
        if ($company->status !== 'active') {
            return response()->json(['error' => 'Company is not active'], 403);
        }

        // Set tenant database connection
        $this->companyService->setTenantConnection($company);

        // Share company info with all tenant requests
        app()->instance('current_company', $company);

        return $next($request);
    }

    /**
     * Check if the request is for central routes
     */
    protected function isCentralRoute(Request $request): bool
    {
        $centralRoutes = [
            'api/central',
            'api/auth/login',
            'api/auth/register',
        ];

        $path = $request->path();
        
        foreach ($centralRoutes as $route) {
            if (str_starts_with($path, $route)) {
                return true;
            }
        }

        return false;
    }
}
