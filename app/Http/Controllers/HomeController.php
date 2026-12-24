<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    /** Pintu masuk: tamu ke katalog publik, pengguna login ke halaman utama sesuai role. */
    public function __invoke(Request $request)
    {
        $user = $request->user();

        return redirect()->route($user ? $user->rumahRoute() : 'katalog');
    }
}
