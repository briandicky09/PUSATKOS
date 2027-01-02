<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Helper portable untuk pencarian SQL LIKE agar karakter wildcard (%, _, !)
 * diperlakukan secara literal pada SQLite, MySQL, maupun PostgreSQL.
 */
final class SqlLike
{
    public static function escape(string $value): string
    {
        return str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value);
    }

    public static function containsPattern(string $value): string
    {
        return '%'.self::escape($value).'%';
    }

    public static function whereContains(Builder $query, string $column, string $value): Builder
    {
        $operator = DB::getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';

        return $query->whereRaw("{$column} {$operator} ? ESCAPE '!'", [self::containsPattern($value)]);
    }

    public static function orWhereContains(Builder $query, string $column, string $value): Builder
    {
        $operator = DB::getDriverName() === 'pgsql' ? 'ILIKE' : 'LIKE';

        return $query->orWhereRaw("{$column} {$operator} ? ESCAPE '!'", [self::containsPattern($value)]);
    }
}
