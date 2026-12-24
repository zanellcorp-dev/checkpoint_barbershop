<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        $target = safe_redirect_url($request->query('redirect'));

        if ($user = $request->user()) {
            return $this->setelahLogin($user, $target);
        }

        return view('auth.login', ['redirect_target' => $target]);
    }

    public function login(Request $request)
    {
        $target = safe_redirect_url($request->input('redirect'));
        $email = trim((string) $request->input('email'));
        $pass = (string) $request->input('password');

        // Batas percobaan login sengaja dinonaktifkan (sama seperti aplikasi lama)
        if ($email !== '' && $pass !== ''
            && Auth::attempt(['email' => $email, 'password' => $pass, 'status' => 'Aktif'])) {
            $request->session()->regenerate();

            return $this->setelahLogin(Auth::user(), $target);
        }

        return $this->kembali($target)->with('error', 'Email atau kata sandi salah.');
    }

    public function register(Request $request)
    {
        $target = safe_redirect_url($request->input('redirect'));
        $nama = trim((string) $request->input('nama'));
        $email = trim((string) $request->input('email'));
        $noHpRaw = trim((string) $request->input('no_hp'));
        $noHp = preg_replace('/[^0-9]/', '', $noHpRaw);
        $pass = (string) $request->input('password');
        $konfirmasi = (string) $request->input('password_confirmation');

        if ($nama === '' || mb_strlen($nama) > 100) {
            $error = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
        } elseif (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $error = 'Format alamat email tidak valid.';
        } elseif ($noHpRaw !== $noHp || $noHp === '' || strlen($noHp) > 15) {
            $error = 'Nomor WhatsApp wajib diisi, hanya angka (0-9), dan maksimal 15 digit.';
        } elseif (strlen($pass) < 6) {
            $error = 'Kata sandi minimal 6 karakter.';
        } elseif (! hash_equals($pass, $konfirmasi)) {
            $error = 'Konfirmasi kata sandi tidak sama dengan kata sandi.';
        } elseif (User::where('email', $email)->exists()) {
            $error = 'Email sudah terdaftar. Gunakan email lain.';
        } else {
            try {
                User::create([
                    'nama' => $nama, 'email' => $email, 'no_hp' => $noHp,
                    'password' => $pass, 'role' => 'customer', 'status' => 'Aktif',
                ]);

                return $this->kembali($target)->with('success', 'Registrasi berhasil! Silakan masuk dengan akun Anda.');
            } catch (QueryException $e) {
                $error = 'Email sudah terdaftar. Gunakan email lain.';
            }
        }

        return $this->kembali($target)->with('error', $error);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /** Pelanggan boleh kembali ke halaman tujuan; staf selalu ke dashboard rolenya. */
    private function setelahLogin(User $user, string $target)
    {
        if ($user->role === 'customer' && $target !== '') {
            return redirect($target);
        }

        return redirect()->route($user->rumahRoute());
    }

    private function kembali(string $target)
    {
        return redirect()->route('login', $target !== '' ? ['redirect' => $target] : []);
    }
}
