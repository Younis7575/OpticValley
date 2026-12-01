<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $permission = $permissions[0];
        if (! collect($permissions)->contains(fn ($p) => $request->user()?->hasPermission($p))) {
            if ($permission === 'dashboard' && $request->user()?->isAdmin()) {
                // Staff without dashboard access land on the first section they can use.
                foreach (['my_orders' => 'admin.partner.orders.index', 'my_products' => 'admin.products.index', 'orders' => 'admin.orders.index', 'products' => 'admin.products.index', 'content' => 'admin.pages.index', 'marketing' => 'admin.coupons.index'] as $perm => $route) {
                    if ($request->user()->hasPermission($perm)) {
                        return redirect()->route($route);
                    }
                }
            }
            abort(403, 'Your role does not allow access to this section.');
        }

        return $next($request);
    }
}
