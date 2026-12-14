<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password
            && ! $request->routeIs('security.edit', 'user-password.update', 'password.confirm', 'password.confirm.store', 'logout')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Bạn cần đổi mật khẩu trước khi tiếp tục.'], 423);
            }

            return redirect()->route('security.edit');
        }

        return $next($request);
    }
}
