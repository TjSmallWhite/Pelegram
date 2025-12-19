<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache; // 引入 Cache

class UpdateUserActivity
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            // Key 格式: user-is-online-{id}
            // 有效期: 2分钟 (前端需要至少每 1-1.5 分钟请求一次)
            $expiresAt = now()->addMinutes(2);
            Cache::put('user-is-online-' . Auth::id(), true, $expiresAt);
        }

        return $next($request);
    }
}
