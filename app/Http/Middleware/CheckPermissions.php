<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckPermissions
{
    private const LEVELS = ['low' => 1, 'medium' => 2, 'high' => 3, 'absolute' => 4];

    public function handle(Request $request, Closure $next, string $requiredPermissions)
    {
        $userLevel = self::LEVELS[$request->user()->permissions] ?? 0;
        $requiredLevel = self::LEVELS[$requiredPermissions] ?? PHP_INT_MAX;

        if ($userLevel >= $requiredLevel) {
            return $next($request);
        }

        abort_if($request->expectsJson(), 403);

        return redirect()->route('403');
    }
}
