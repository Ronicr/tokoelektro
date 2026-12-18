<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Pembaca parameter filter (query string) yang aman.
 * Nilai yang tidak valid / diselewengkan (mis. ?status[]=x) dianggap "tidak diisi",
 * sehingga halaman daftar tidak pernah error karena input filter yang aneh.
 */
class QueryFilter
{
    /** Teks. Bila $allowed diberikan, nilai di luar daftar dianggap tidak diisi. */
    public static function string(Request $request, string $key, ?array $allowed = null): ?string
    {
        $value = $request->query($key);

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $value = trim($value);

        if ($allowed !== null && ! in_array($value, $allowed, true)) {
            return null;
        }

        return $value;
    }

    /** Bilangan bulat tidak negatif. */
    public static function int(Request $request, string $key): ?int
    {
        $value = $request->query($key);

        if (! is_string($value) || ! ctype_digit($value)) {
            return null;
        }

        return (int) $value;
    }

    /** Tanggal berformat Y-m-d (awal hari). Selain itu dianggap tidak diisi. */
    public static function date(Request $request, string $key): ?Carbon
    {
        $value = $request->query($key);

        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $value);
        } catch (\Throwable $e) {
            return null;
        }

        // Tanggal mustahil (mis. 2026-02-31) "meluap" ke bulan berikutnya -> tolak
        if (! $date || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $date->startOfDay();
    }
}
