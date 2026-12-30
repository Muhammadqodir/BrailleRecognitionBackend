<?php

namespace App\Support;

use Illuminate\Database\MySqlConnection;
use Illuminate\Support\Facades\DB;

/**
 * Raw SQL fragments that differ between MariaDB (production) and SQLite
 * (tests), built through the connection's own grammar.
 */
class Sql
{
    /**
     * A JSON field as text, e.g. json('result_json', 'engine'). On MariaDB
     * json_value(): over all scans it is ten times faster than the
     * json_unquote(json_extract()) Laravel writes.
     */
    public static function json(string $column, string $key): string
    {
        if (DB::connection()->getDriverName() === 'mariadb' || (DB::connection() instanceof MySqlConnection && DB::connection()->isMaria())) {
            return 'json_value('.DB::connection()->getQueryGrammar()->wrap($column).", '$.\"{$key}\"')";
        }

        return DB::connection()->getQueryGrammar()->wrap("{$column}->{$key}");
    }

    /**
     * Where a translation was read: "device" when the phone recognised it,
     * "web" for the website's photo translator, "server" for everything else
     * (the OCR host, and all legacy rows).
     */
    public static function engine(): string
    {
        $engine = self::json('result_json', 'engine');

        return "CASE {$engine} WHEN 'device' THEN 'device' WHEN 'web' THEN 'web' ELSE 'server' END";
    }

    /** A translation that found no text. */
    public static function emptyResult(): string
    {
        return "(result IS NULL OR TRIM(result) = '')";
    }
}
