<?php

namespace App\Services;

use Illuminate\Http\Request;

/**
 * Unggah gambar produk/layanan ke public/uploads (maks. 2 MB, JPG/PNG/WEBP).
 */
class UploadGambar
{
    /**
     * Mengembalikan path relatif (uploads/xxx.jpg), null bila tidak ada file,
     * dan mengisi $galat bila file ditolak.
     */
    public static function simpan(Request $request, string $field, string $prefix, ?string &$galat = null): ?string
    {
        $galat = null;
        $f = $request->file($field);
        if ($f === null) {
            return null;
        }
        if (! $f->isValid()) {
            $galat = in_array($f->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'Ukuran gambar terlalu besar (maksimal 2 MB).'
                : 'Gambar gagal diunggah. Coba lagi.';

            return null;
        }
        if ($f->getSize() > 2 * 1024 * 1024) {
            $galat = 'Ukuran gambar terlalu besar (maksimal 2 MB).';

            return null;
        }
        $info = @getimagesize($f->getPathname());
        $ekstensi = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        if ($info === false || ! isset($ekstensi[$info[2]])) {
            $galat = 'File harus berupa gambar JPG, PNG, atau WEBP.';

            return null;
        }
        $dir = public_path('uploads');
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true)) {
            $galat = 'Folder uploads tidak dapat dibuat.';

            return null;
        }
        $nama = $prefix.'_'.bin2hex(random_bytes(8)).'.'.$ekstensi[$info[2]];
        try {
            $f->move($dir, $nama);
        } catch (\Throwable $e) {
            $galat = 'Gambar gagal disimpan ke folder uploads.';

            return null;
        }

        return 'uploads/'.$nama;
    }

    /** Path gambar hasil unggahan yang sah (sesuai pola nama buatan simpan()). */
    public static function valid(?string $path): bool
    {
        return (bool) $path && (bool) preg_match('#^uploads/(produk|layanan)_[a-f0-9]{16}\.(jpg|png|webp)$#', $path);
    }

    /** Hapus file hasil unggahan (bukan URL luar, bukan .htaccess/index.html). */
    public static function hapus(?string $path): void
    {
        if (self::valid($path)) {
            $full = public_path($path);
            if (is_file($full)) {
                @unlink($full);
            }
        }
    }
}
