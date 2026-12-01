<?php
// test_pricing.php - Chay thu nghiem 9 ca kiem thu PricingService::calculate()
require_once __DIR__ . '/app/config/config.php';
require_once __DIR__ . '/app/core/helpers.php';
require_once __DIR__ . '/app/core/Database.php';
require_once __DIR__ . '/app/core/Model.php';
require_once __DIR__ . '/app/models/Coupon.php';
require_once __DIR__ . '/app/services/PricingService.php';

header('Content-Type: text/plain; charset=utf-8');

$cases = [
    ['name' => '1. Ma hop le % co tran (1.000.000d, SALE10)', 'subtotal' => 1000000, 'code' => 'SALE10', 'ship' => 'standard'],
    ['name' => '2. Ma giam co dinh (500.000d, GIAM50K)', 'subtotal' => 500000, 'code' => 'GIAM50K', 'ship' => 'standard'],
    ['name' => '3. Don chua dat toi thieu (100.000d, GIAM50K)', 'subtotal' => 100000, 'code' => 'GIAM50K', 'ship' => 'standard'],
    ['name' => '4. Ma da het han (300.000d, HETHAN2025)', 'subtotal' => 300000, 'code' => 'HETHAN2025', 'ship' => 'standard'],
    ['name' => '5. Ma da het luot (300.000d, HETLUOT)', 'subtotal' => 300000, 'code' => 'HETLUOT', 'ship' => 'standard'],
    ['name' => '6. Giam co dinh vuot tien hang (10.000d, GIAM50K - gia lap min_order=0)', 'subtotal' => 10000, 'code' => 'GIAM50K', 'ship' => 'standard'],
    ['name' => '7. Mien phi van chuyen (600.000d, khong ma, standard)', 'subtotal' => 600000, 'code' => '', 'ship' => 'standard'],
    ['name' => '8. Chua dat nguong freeship (200.000d, khong ma, express)', 'subtotal' => 200000, 'code' => '', 'ship' => 'express'],
    ['name' => '9. Ma khong ton tai (300.000d, KHONGCO123)', 'subtotal' => 300000, 'code' => 'KHONGCO123', 'ship' => 'standard'],
];

foreach ($cases as $c) {
    $lines = [['line_total' => $c['subtotal']]];
    $res = PricingService::calculate($lines, $c['code'], $c['ship']);
    echo "=== {$c['name']} ===\n";
    echo "Subtotal: {$res['subtotal']} | Discount: {$res['discount']} | Ship: {$res['shipping_fee']} | Total: {$res['total']}\n";
    if (!empty($res['errors'])) {
        echo "Errors: " . implode('; ', $res['errors']) . "\n";
    }
    echo "\n";
}
