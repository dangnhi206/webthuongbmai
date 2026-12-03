<?php
class Order extends Model
{
    protected static string $table = 'orders';

    public static function findWithItems(int $id): ?array
    {
        $order = static::find($id);
        if (!$order) {
            return null;
        }
        $items = OrderItem::forOrder($id);
        $products = Product::findManyWithImage(array_column($items, 'product_id'));
        foreach ($items as &$item) {
            $item['image'] = $products[$item['product_id']]['image'] ?? null;
        }
        unset($item);
        $order['items'] = $items;
        return $order;
    }
}
