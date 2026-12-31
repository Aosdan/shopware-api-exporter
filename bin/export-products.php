#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Export Shopware 6 products to CSV via the Admin API.
 *
 * Usage:
 *   php bin/export-products.php --demo                 # fictional sample data, no credentials
 *   php bin/export-products.php --limit=50 --out=products.csv
 *
 * Real runs read SHOPWARE_URL, SHOPWARE_CLIENT_ID and SHOPWARE_CLIENT_SECRET
 * from the environment (integration access keys, see .env.example).
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use ShopwareExporter\CsvExporter;
use ShopwareExporter\DemoData;
use ShopwareExporter\ShopwareApiException;
use ShopwareExporter\ShopwareClient;

$options = getopt('', ['demo', 'limit::', 'out::', 'help']);
if (isset($options['help'])) {
    fwrite(STDOUT, "Usage: php bin/export-products.php [--demo] [--limit=N] [--out=FILE]\n");
    exit(0);
}

$limit = isset($options['limit']) && $options['limit'] !== false ? max(1, (int) $options['limit']) : null;
$out = $options['out'] ?? null;

try {
    if (isset($options['demo'])) {
        $products = DemoData::products();
        if ($limit !== null) {
            $products = array_slice($products, 0, $limit);
        }
    } else {
        $url = getenv('SHOPWARE_URL') ?: '';
        $clientId = getenv('SHOPWARE_CLIENT_ID') ?: '';
        $clientSecret = getenv('SHOPWARE_CLIENT_SECRET') ?: '';
        if ($url === '' || $clientId === '' || $clientSecret === '') {
            fwrite(STDERR, "Missing SHOPWARE_URL / SHOPWARE_CLIENT_ID / SHOPWARE_CLIENT_SECRET.\n");
            fwrite(STDERR, "Copy .env.example, fill in your integration keys, or run with --demo.\n");
            exit(2);
        }
        $products = (new ShopwareClient($url, $clientId, $clientSecret))->fetchProducts($limit);
    }

    $stream = $out === null ? STDOUT : fopen($out, 'wb');
    if ($stream === false) {
        throw new RuntimeException("Cannot open output file: {$out}");
    }

    $rows = (new CsvExporter())->writeCsv($products, $stream);
    if ($out !== null) {
        fclose($stream);
        fwrite(STDERR, "Wrote {$rows} products to {$out}\n");
    }
} catch (ShopwareApiException | RuntimeException $e) {
    fwrite(STDERR, 'Export failed: ' . $e->getMessage() . "\n");
    exit(1);
}
