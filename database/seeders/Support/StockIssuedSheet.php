<?php

namespace Database\Seeders\Support;

use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Reads database/seeders/data/stock-issued.csv: the IT team's "Stock items issued and
 * dispatched to users" spreadsheet ("Stock Out" sheet), cleaned for import.
 *
 * Each row keeps the spreadsheet's raw values next to the cleaned ones (date_raw,
 * serial_raw, condition_raw, department_raw) and explains every correction in a
 * *_note column, so the import can be reviewed against the original.
 */
class StockIssuedSheet
{
    public const PATH = __DIR__.'/../data/stock-issued.csv';

    /**
     * @return Collection<int, array<string, string>>
     */
    public static function rows(): Collection
    {
        $handle = fopen(self::PATH, 'r') ?: throw new RuntimeException('Cannot open '.self::PATH);
        $header = fgetcsv($handle, escape: '');
        $rows = [];

        while (($values = fgetcsv($handle, escape: '')) !== false) {
            $rows[] = array_combine($header, $values);
        }

        fclose($handle);

        return collect($rows);
    }

    /**
     * Every department named in the sheet, in alphabetical order.
     *
     * @return list<string>
     */
    public static function departments(): array
    {
        return self::rows()->pluck('department')->filter()->unique()->sort()->values()->all();
    }

    /**
     * The IT staff who issued items ("Given By"), in alphabetical order.
     *
     * @return list<string>
     */
    public static function issuers(): array
    {
        return self::rows()->pluck('issued_by')->filter()->unique()->sort()->values()->all();
    }
}
