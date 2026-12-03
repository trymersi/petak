<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;

/** Akun diblokir tidak bisa memakai sesi atau token yang masih tersisa. */
class RejectBanned
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->status === 'banned') {
            throw new ApiException('account_banned', 'Akun ini diblokir.', 403);
        }

        return $next($request);
    }
}
