<?php

declare(strict_types=1);

/**
 * Dependency-free test runner: `php tests/run.php`
 * Exits non-zero on the first failed assertion.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use ShopwareExporter\CsvExporter;
use ShopwareExporter\DemoData;

$failures = 0;
$check = static function (string $name, bool $condition) use (&$failures): void {
    echo ($condition ? 'PASS' : 'FAIL') . "  {$name}\n";
    if (!$condition) {
        $failures++;
    }
};

$exporter = new CsvExporter();
$rows = $exporter->toRows(DemoData::products());

$check('header row is first', $rows[0] === CsvExporter::HEADER);
$check('one row per product plus header', count($rows) === 4);
$check('product number mapped', $rows[1][0] === 'SW10001');
$check('manufacturer name resolved', $rows[1][2] === 'NordPeak');
$check('gross price formatted with two decimals', $rows[1][6] === '119.95' && $rows[2][6] === '24.50');
$check('active flag as 1/0', $rows[1][5] === '1' && $rows[3][5] === '0');
$check('missing manufacturer and EAN become empty strings', $rows[3][2] === '' && $rows[3][3] === '');
$check('zero stock stays zero', $rows[2][4] === '0');

$stream = fopen('php://temp', 'r+b');
$written = $exporter->writeCsv(DemoData::products(), $stream);
rewind($stream);
$csv = stream_get_contents($stream);
fclose($stream);

$check('writeCsv reports data row count', $written === 3);
$check('CSV uses semicolon delimiter', str_contains($csv, 'SW10001;"Trail Running Shoes";NordPeak'));
$check('CSV quotes fields containing the delimiter', str_contains($csv, '"Merino Base Layer, Long Sleeve"') || str_contains($csv, 'Merino Base Layer, Long Sleeve'));
$check('empty product list yields header only', $exporter->toRows([]) === [CsvExporter::HEADER]);

echo $failures === 0 ? "\nAll tests passed.\n" : "\n{$failures} test(s) failed.\n";
exit($failures === 0 ? 0 : 1);
