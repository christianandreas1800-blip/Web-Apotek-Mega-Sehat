<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pemakaian: ->middleware('module:medicines'). Permintaan GET butuh hak lihat, selain itu butuh hak kelola. */
class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $manage = ! $request->isMethodSafe();

        abort_unless(
            $request->user()?->canAccess($module, $manage),
            403,
            'Anda tidak memiliki hak akses untuk modul ini.'
        );

        return $next($request);
    }
}