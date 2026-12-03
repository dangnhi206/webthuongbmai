<?php
class OrderService
{
    public static function placeOrder(
        int $userId,
        array $cartLines,
        ?string $couponCode,
        string $shippingMethod,
        array $shippingInfo
    ): int {
        if (empty($cartLines)) {
            throw new RuntimeException('Giỏ hàng trống, không thể đặt hàng.');
        }

        $db = Database::getInstance();
        $db->beginTransaction();

        try {
            $freshLines = [];
            foreach ($cartLines as $line) {
                $productId = (int) $line['product_id'];
                $qty = (int) $line['quantity'];

                $stmt = $db->prepare('SELECT * FROM products WHERE id = :id FOR UPDATE');
                $stmt->execute(['id' => $productId]);
                $product = $stmt->fetch();

                if (!$product) {
                    throw new RuntimeException('Một sản phẩm trong giỏ hàng không còn tồn tại.');
                }
                if ($product['status'] !== 'active') {
                    throw new RuntimeException('Sản phẩm "' . $product['name'] . '" đã ngừng kinh doanh.');
                }
                if ((int) $product['stock'] < $qty) {
                    throw new RuntimeException(
                        'Sản phẩm "' . $product['name'] . '" chỉ còn ' . $product['stock'] . ' sản phẩm trong kho.'
                    );
                }

                $freshLines[$productId] = [
                    'product_id' => $productId,
                    'quantity' => $qty,
                    'line_total' => (float) $product['price'] * $qty,
                    'product' => $product,
                ];
            }

            $pricing = PricingService::calculate(array_values($freshLines), $couponCode, $shippingMethod);
            if (!empty($pricing['errors'])) {
                throw new RuntimeException(implode(' ', $pricing['errors']));
            }

            $code = self::generateOrderCode($db);
            $orderStmt = $db->prepare(
                'INSERT INTO orders (code, user_id, receiver_name, phone, address, shipping_method,
                                     shipping_fee, subtotal, discount, total, coupon_id, payment_method, status, created_at)
                 VALUES (:code, :user_id, :receiver_name, :phone, :address, :shipping_method,
                         :shipping_fee, :subtotal, :discount, :total, :coupon_id, :payment_method, 'PENDING', NOW())'
            );
            $orderStmt->execute([
                'code' => $code,
                'user_id' => $userId,
                'receiver_name' => $shippingInfo['receiver_name'],
                'phone' => $shippingInfo['phone'],
                'address' => $shippingInfo['address'],
                'shipping_method' => $shippingMethod,
                'shipping_fee' => $pricing['shipping_fee'],
                'subtotal' => $pricing['subtotal'],
                'discount' => $pricing['discount'],
                'total' => $pricing['total'],
                'coupon_id' => $pricing['coupon']['id'] ?? null,
                'payment_method' => 'cod',
            ]);
            $orderId = (int) $db->lastInsertId();

            $itemStmt = $db->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, price, quantity, line_total)
                 VALUES (:order_id, :product_id, :product_name, :price, :quantity, :line_total)'
            );
            foreach ($freshLines as $productId => $line) {
                $product = $line['product'];
                $itemStmt->execute([
                    'order_id' => $orderId,
                    'product_id' => $productId,
                    'product_name' => $product['name'],
                    'price' => $product['price'],
                    'quantity' => $line['quantity'],
                    'line_total' => $line['line_total'],
                ]);

                $db->prepare('UPDATE products SET stock = stock - :qty1, sold_count = sold_count + :qty2 WHERE id = :id')
                   ->execute(['qty1' => $line['quantity'], 'qty2' => $line['quantity'], 'id' => $productId]);
            }

            if ($pricing['coupon'] !== null) {
                $db->prepare('UPDATE coupons SET used_count = used_count + 1 WHERE id = :id')
                   ->execute(['id' => $pricing['coupon']['id']]);
            }

            $db->commit();
            return $orderId;
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }

    private static function generateOrderCode(PDO $db): string
    {
        $prefix = 'DH' . date('Ymd');
        $stmt = $db->prepare('SELECT COUNT(*) FROM orders WHERE code LIKE :prefix');
        $stmt->execute(['prefix' => $prefix . '%']);
        $countToday = (int) $stmt->fetchColumn() + 1;
        return $prefix . '-' . str_pad((string) $countToday, 4, '0', STR_PAD_LEFT);
    }
}
