<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;

class ReferenceNumber
{
    public function next(string $prefix): string
    {
        $key = $prefix.'-'.now()->format('Ymd');

        $allocate = function () use ($key): string {
            DB::table('sequences')->insertOrIgnore([
                'key' => $key,
                'value' => 0,
            ]);

            $row = DB::table('sequences')->where('key', $key)->lockForUpdate()->first();
            $next = ((int) ($row->value ?? 0)) + 1;
            DB::table('sequences')->where('key', $key)->update(['value' => $next]);

            return sprintf('%s-%04d', $key, $next);
        };

        if (DB::transactionLevel() > 0) {
            return $allocate();
        }

        return DB::transaction($allocate);
    }
}
