<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnforcePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $path = trim($request->path(), '/');

        if (
            $user
            && $user->must_change_password
            && !in_array($path, ['password/change', 'logout', 'manifest.json', 'sw.js'], true)
        ) {
            return redirect()->route('password.change');
        }

        return $next($request);
    }
}
