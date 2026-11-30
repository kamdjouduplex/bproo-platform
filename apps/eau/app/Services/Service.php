<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

abstract class Service
{
    protected function tx(callable $callback): mixed
    {
        if (DB::transactionLevel() > 0) {
            return $callback();
        }

        return DB::transaction(function () use ($callback) {
            app(StockService::class)->acquire();

            return $callback();
        });
    }

    protected function isUniqueViolation(QueryException $exception): bool
    {
        $state = (string) ($exception->errorInfo[0] ?? '');

        return in_array($state, ['23000', '23505'], true);
    }
}
