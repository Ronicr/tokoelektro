<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use LogicException;

/** Penomoran invoice harian yang aman untuk transaksi bersamaan. */
class DocumentNumber
{
    public static function ensure(string $prefix, CarbonInterface $date): void
    {
        DB::table('document_sequences')->insertOrIgnore([
            'sequence_key' => self::key($prefix, $date),
            'last_number' => 0,
        ]);
    }

    public static function next(string $prefix, CarbonInterface $date): string
    {
        if (DB::transactionLevel() < 1) {
            throw new LogicException('DocumentNumber::next() wajib dipanggil di dalam DB::transaction().');
        }

        $key = self::key($prefix, $date);
        $incremented = DB::table('document_sequences')
            ->where('sequence_key', $key)
            ->update(['last_number' => DB::raw('last_number + 1')]);

        if ($incremented === 0) {
            self::ensure($prefix, $date);
            DB::table('document_sequences')
                ->where('sequence_key', $key)
                ->update(['last_number' => DB::raw('last_number + 1')]);
        }

        $number = (int) DB::table('document_sequences')->where('sequence_key', $key)->value('last_number');

        return $key.'-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }

    private static function key(string $prefix, CarbonInterface $date): string
    {
        return $prefix.'-'.$date->format('Ymd');
    }
}
