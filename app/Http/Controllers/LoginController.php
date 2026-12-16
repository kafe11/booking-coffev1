<?php

namespace App\Http\Controllers;

use App\Models\pelangganModel;
use App\Models\PengelolaModel;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    // show halaman login
    public function showLogin()
    {
        return view('auth.login');
    }

    // login pelanggan
    public function loginPelanggan(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required',
        ]);

        // LOGIN PELANGGAN
        $pelanggan = pelangganModel::where('username', $request->username)->first();
        if ($pelanggan && $request->password === $pelanggan->password) {
            // Bersihkan session aktor sebelumnya dan ganti ID session.
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            session([
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'nama_pelanggan' => $pelanggan->nama_pelanggan,
            ]);

            return redirect()->route('home-login');
        }

        // LOGIN PENGELOLA
        $pengelola = PengelolaModel::where('username', $request->username)->first();
        if ($pengelola && $request->password === $pengelola->password) {
            // Bersihkan session aktor sebelumnya dan ganti ID session.
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            session([
                'id_pengelola' => $pengelola->id_pengelola,
                'nama_pengelola' => $pengelola->nama_pengelola,
            ]);
            return redirect()->route('admin.dashboard');
        }

        return back()->with('gagal', 'Username atau password salah');
    }


    // logout pelanggan
    public function logutPelanggan(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // back landing page
        // return view('home');
        return redirect()->route('home');
    }

    // logout pengelola
    public function logutPengelola(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // back landing page
        return redirect()->route('login');
    }

}
