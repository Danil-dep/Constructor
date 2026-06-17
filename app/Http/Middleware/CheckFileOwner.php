<?php

namespace App\Http\Middleware;

use App\Models\File;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckFileOwner
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $fileId = $request->route('file') ?? $request->route('id');
        
        $file = File::find($fileId);
        
        if (!$file || $file->user_id !== Auth::id()) {
            abort(403, 'Доступ запрещен.');
        }
        
        return $next($request);
    }
}