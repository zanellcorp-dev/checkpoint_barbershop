<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CekRole
{
    /**
     * Pembatasan akses berdasarkan role (padanan cek_role() di aplikasi lama).
     * Tamu diarahkan ke katalog; role yang tidak sesuai diarahkan ke halaman utamanya.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('katalog');
        }
        if ($user->status !== 'Aktif') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('katalog');
        }
        if ($roles && ! in_array($user->role, $roles, true)) {
            return redirect()->route($user->rumahRoute());
        }

        return $next($request);
    }
}
