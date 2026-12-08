<?php

namespace App\Http\Middleware;

use App\Services\AclService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAclPermission
{
    public function __construct(
        private AclService $aclService
    ) {}

    public function handle(
        Request $request,
        Closure $next,
        string $controller,
        string $action,
        string $permission = '*'
    ): Response {

        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $this->aclService->hasAccess(
            $user,
            $controller,
            $action,
            $permission
        )) {
            abort(403, 'You are not authorized to access this resource.');
        }

        return $next($request);
    }
}
