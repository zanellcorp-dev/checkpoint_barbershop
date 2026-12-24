<?php

use Illuminate\Support\HtmlString;

if (! function_exists('rupiah')) {
    function rupiah($angka): string
    {
        return 'Rp'.number_format((float) $angka, 0, ',', '.');
    }
}

if (! function_exists('js_attr')) {
    /** Aman dipakai di atribut HTML onclick (hindari tanda kutip merusak atribut). */
    function js_attr($v): HtmlString
    {
        return new HtmlString(htmlspecialchars(json_encode($v, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'));
    }
}

if (! function_exists('gambar_url')) {
    /** URL gambar: URL luar dipakai apa adanya, path unggahan (uploads/xxx.jpg) dibuat absolut. */
    function gambar_url(?string $path): string
    {
        $path = (string) $path;
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return asset(ltrim($path, '/'));
    }
}

if (! function_exists('safe_redirect_url')) {
    /** Hanya menerima path internal; menolak URL luar / skema berbahaya. */
    function safe_redirect_url($url): string
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }
        if (preg_match('#^(https?:|//|\\\\|javascript:)#i', $url)) {
            return '';
        }
        if (str_contains($url, "\n") || str_contains($url, "\r")) {
            return '';
        }

        return '/'.ltrim($url, '/\\');
    }
}

if (! function_exists('tanggal_id')) {
    // 2026-12-22 -> "Selasa, 22 Desember 2026"
    function tanggal_id(string $tanggal): string
    {
        $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $t = strtotime($tanggal);

        return $hari[(int) date('w', $t)].', '.date('j', $t).' '.$bulan[(int) date('n', $t) - 1].' '.date('Y', $t);
    }
}
