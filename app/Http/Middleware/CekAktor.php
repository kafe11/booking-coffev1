<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekAktor
{
    public function handle(Request $request, Closure $next, string ...$aktor): Response
    {
        $pelanggan = $request->session()->has('id_pelanggan');
        $pengelola = $request->session()->has('id_pengelola');

        if (!$pelanggan && !$pengelola) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
            }

            return redirect()->route('login')->with('gagal', 'Silakan login terlebih dahulu.');
        }

        // Session ganda tidak boleh memberikan akses ke kedua aktor.
        if ($pelanggan && $pengelola) {
            abort(403, 'Session tidak valid. Silakan login kembali.');
        }

        $aktorAktif = $pengelola ? 'pengelola' : 'pelanggan';

        if (!in_array($aktorAktif, $aktor, true)) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}
