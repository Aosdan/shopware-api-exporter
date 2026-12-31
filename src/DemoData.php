<?php

declare(strict_types=1);

namespace ShopwareExporter;

/**
 * Sample product entities in the exact shape the Shopware 6 Admin API
 * returns, so the exporter can be tried without a shop or credentials.
 * All data is fictional.
 */
final class DemoData
{
    /** @return list<array<string, mixed>> */
    public static function products(): array
    {
        return [
            [
                'id' => 'a1b2c3d4e5f6478899aabbccddeeff00',
                'productNumber' => 'SW10001',
                'name' => 'Trail Running Shoes',
                'stock' => 42,
                'active' => true,
                'ean' => '4001234567890',
                'price' => [['currencyId' => 'b7d2554b0ce847cd82f3ac9bd1c0dfca', 'gross' => 119.95, 'net' => 100.7983, 'linked' => true]],
                'manufacturer' => ['name' => 'NordPeak'],
            ],
            [
                'id' => 'b2c3d4e5f6a748899aabbccddeeff0011',
                'productNumber' => 'SW10002',
                'name' => 'Insulated Steel Bottle 750ml',
                'stock' => 0,
                'active' => true,
                'ean' => '4001234567906',
                'price' => [['currencyId' => 'b7d2554b0ce847cd82f3ac9bd1c0dfca', 'gross' => 24.5, 'net' => 20.5882, 'linked' => true]],
                'manufacturer' => ['name' => 'NordPeak'],
            ],
            [
                'id' => 'c3d4e5f6a7b848899aabbccddeeff0022',
                'productNumber' => 'SW10003',
                'name' => 'Merino Base Layer, Long Sleeve',
                'stock' => 17,
                'active' => false,
                'ean' => null,
                'price' => [['currencyId' => 'b7d2554b0ce847cd82f3ac9bd1c0dfca', 'gross' => 59.0, 'net' => 49.5798, 'linked' => true]],
                'manufacturer' => null,
            ],
        ];
    }
}
