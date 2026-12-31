<?php

declare(strict_types=1);

namespace ShopwareExporter;

/**
 * Turns raw Shopware product entities into flat CSV rows.
 *
 * Shopware prices are a list of per-currency price objects; the exporter
 * picks the gross price of the first entry and formats it with two decimals.
 */
final class CsvExporter
{
    public const HEADER = ['product_number', 'name', 'manufacturer', 'ean', 'stock', 'active', 'gross_price'];

    /**
     * @param list<array<string, mixed>> $products
     * @return list<list<string>> rows including the header row
     */
    public function toRows(array $products): array
    {
        $rows = [self::HEADER];
        foreach ($products as $product) {
            $rows[] = $this->toRow($product);
        }
        return $rows;
    }

    /** @param array<string, mixed> $product @return list<string> */
    public function toRow(array $product): array
    {
        return [
            (string) ($product['productNumber'] ?? ''),
            (string) ($product['name'] ?? ''),
            (string) ($product['manufacturer']['name'] ?? ''),
            (string) ($product['ean'] ?? ''),
            (string) (int) ($product['stock'] ?? 0),
            !empty($product['active']) ? '1' : '0',
            $this->formatGrossPrice($product['price'] ?? null),
        ];
    }

    /**
     * @param list<array<string, mixed>> $products
     * @param resource $stream
     */
    public function writeCsv(array $products, $stream): int
    {
        $written = 0;
        foreach ($this->toRows($products) as $row) {
            if (fputcsv($stream, $row, ';', '"', '') === false) {
                throw new \RuntimeException('Failed to write CSV row.');
            }
            $written++;
        }
        return $written - 1; // data rows, without header
    }

    private function formatGrossPrice(mixed $price): string
    {
        if (!is_array($price) || $price === []) {
            return '';
        }
        $first = $price[array_key_first($price)];
        $gross = is_array($first) ? ($first['gross'] ?? null) : null;
        return is_numeric($gross) ? number_format((float) $gross, 2, '.', '') : '';
    }
}
