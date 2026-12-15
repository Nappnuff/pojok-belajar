<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTeacher
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->get('teacher')) {
            return redirect('/guru/masuk');
        }

        return $next($request);
    }
}
