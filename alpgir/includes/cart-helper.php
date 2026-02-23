<?php
class CartHelper {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    public function add($product_id, $quantity = 1, $variant_id = null) {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        $key = $variant_id ? $product_id . '_' . $variant_id : $product_id;
        
        if (isset($_SESSION['cart'][$key])) {
            $_SESSION['cart'][$key] += $quantity;
        } else {
            $_SESSION['cart'][$key] = $quantity;
        }
        
        $this->syncWithDatabase($product_id, $quantity, $variant_id, 'add');
        
        return ['success' => true, 'cart_count' => array_sum($_SESSION['cart'])];
    }
    
    public function update($key, $quantity) {
        if (!isset($_SESSION['cart'][$key])) {
            return ['success' => false, 'message' => 'محصول در سبد خرید یافت نشد'];
        }
        
        if ($quantity <= 0) {
            return $this->remove($key);
        }
        
        $_SESSION['cart'][$key] = $quantity;
        
        if (isLoggedIn()) {
            $this->syncWithDatabaseFromSession();
        }
        
        return ['success' => true, 'cart_count' => array_sum($_SESSION['cart'])];
    }
    
    public function remove($key) {
        if (isset($_SESSION['cart'][$key])) {
            unset($_SESSION['cart'][$key]);
            
            if (isLoggedIn()) {
                $this->db->prepare("DELETE FROM cart_items WHERE cart_id = (SELECT id FROM carts WHERE user_id = ?) AND product_key = ?")
                         ->execute([currentUserId(), $key]);
            }
        }
        
        return ['success' => true, 'cart_count' => array_sum($_SESSION['cart'])];
    }
    
    public function clear() {
        $_SESSION['cart'] = [];
        
        if (isLoggedIn()) {
            $this->db->prepare("DELETE FROM cart_items WHERE cart_id = (SELECT id FROM carts WHERE user_id = ?)")
                     ->execute([currentUserId()]);
        }
        
        return ['success' => true];
    }
    
    public function getItems() {
        if (empty($_SESSION['cart'])) {
            return [];
        }
        
        $items = [];
        $product_ids = [];
        $variant_ids = [];
        
        foreach ($_SESSION['cart'] as $key => $quantity) {
            $parts = explode('_', $key);
            $product_ids[] = $parts[0];
            if (isset($parts[1])) {
                $variant_ids[] = $parts[1];
            }
        }
        
        $product_ids = array_unique($product_ids);
        
        if (!empty($product_ids)) {
            $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
            $stmt = $this->db->prepare("
                SELECT p.*, 
                       (SELECT image FROM product_images WHERE product_id = p.id AND is_main = 1 LIMIT 1) as main_image 
                FROM products p 
                WHERE p.id IN ($placeholders) AND p.status = 'published'
            ");
            $stmt->execute($product_ids);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $products_by_id = [];
            foreach ($products as $product) {
                $products_by_id[$product['id']] = $product;
            }
            
            $variants = [];
            if (!empty($variant_ids)) {
                $variant_placeholders = implode(',', array_fill(0, count($variant_ids), '?'));
                $stmt = $this->db->prepare("SELECT * FROM product_variants WHERE id IN ($variant_placeholders)");
                $stmt->execute($variant_ids);
                $variant_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($variant_results as $variant) {
                    $variants[$variant['id']] = $variant;
                }
            }
            
            foreach ($_SESSION['cart'] as $key => $quantity) {
                $parts = explode('_', $key);
                $product_id = $parts[0];
                $variant_id = $parts[1] ?? null;
                
                if (isset($products_by_id[$product_id])) {
                    $product = $products_by_id[$product_id];
                    $item = [
                        'key' => $key,
                        'product_id' => $product_id,
                        'variant_id' => $variant_id,
                        'quantity' => $quantity,
                        'name' => $product['name'],
                        'image' => $product['main_image'] ?? 'default.jpg',
                        'sku' => $product['sku']
                    ];
                    
                    if ($variant_id && isset($variants[$variant_id])) {
                        $variant = $variants[$variant_id];
                        $item['variant'] = $variant;
                        $item['price'] = $variant['price'];
                        $item['name'] .= ' - ' . ($variant['color'] ?? '') . ' ' . ($variant['size'] ?? '');
                    } else {
                        $item['price'] = $product['price'];
                    }
                    
                    $item['subtotal'] = $item['price'] * $quantity;
                    
                    $items[] = $item;
                }
            }
        }
        
        return $items;
    }
    
    public function getTotal() {
        $items = $this->getItems();
        $total = 0;
        
        foreach ($items as $item) {
            $total += $item['subtotal'];
        }
        
        return $total;
    }
    
    public function getCount() {
        return isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
    }
    
    public function applyCoupon($code) {
        $stmt = $this->db->prepare("
            SELECT * FROM discounts 
            WHERE code = ? AND status = 'active' 
            AND (start_date IS NULL OR start_date <= NOW()) 
            AND (end_date IS NULL OR end_date >= NOW())
            AND (usage_limit IS NULL OR used_count < usage_limit)
        ");
        $stmt->execute([$code]);
        $coupon = $stmt->fetch();
        
        if (!$coupon) {
            return ['success' => false, 'message' => 'کد تخفیف معتبر نیست'];
        }
        
        $total = $this->getTotal();
        
        if ($coupon['min_purchase'] > 0 && $total < $coupon['min_purchase']) {
            return ['success' => false, 'message' => 'حداقل مبلغ خرید برای این کد تخفیف ' . formatPrice($coupon['min_purchase']) . ' است'];
        }
        
        $discount = 0;
        if ($coupon['type'] == 'percent') {
            $discount = ($total * $coupon['value'] / 100);
            if ($coupon['max_discount_amount'] > 0 && $discount > $coupon['max_discount_amount']) {
                $discount = $coupon['max_discount_amount'];
            }
        } elseif ($coupon['type'] == 'fixed') {
            $discount = $coupon['value'];
        } elseif ($coupon['type'] == 'shipping') {
            $_SESSION['free_shipping'] = true;
            return ['success' => true, 'discount' => 0, 'message' => 'ارسال رایگان اعمال شد'];
        }
        
        $_SESSION['coupon'] = [
            'id' => $coupon['id'],
            'code' => $coupon['code'],
            'discount' => $discount,
            'type' => $coupon['type']
        ];
        
        return ['success' => true, 'discount' => $discount];
    }
    
    private function syncWithDatabase($product_id, $quantity, $variant_id, $action) {
        if (!isLoggedIn()) {
            return;
        }
        
        $cart_id = $this->getUserCartId();
        $key = $variant_id ? $product_id . '_' . $variant_id : $product_id;
        
        if ($action == 'add') {
            $stmt = $this->db->prepare("
                INSERT INTO cart_items (cart_id, product_key, product_id, variant_id, quantity) 
                VALUES (?, ?, ?, ?, ?) 
                ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)
            ");
            $stmt->execute([$cart_id, $key, $product_id, $variant_id, $quantity]);
        }
    }
    
    private function syncWithDatabaseFromSession() {
        if (!isLoggedIn() || empty($_SESSION['cart'])) {
            return;
        }
        
        $cart_id = $this->getUserCartId();
        
        $this->db->prepare("DELETE FROM cart_items WHERE cart_id = ?")->execute([$cart_id]);
        
        foreach ($_SESSION['cart'] as $key => $quantity) {
            $parts = explode('_', $key);
            $product_id = $parts[0];
            $variant_id = $parts[1] ?? null;
            
            $stmt = $this->db->prepare("
                INSERT INTO cart_items (cart_id, product_key, product_id, variant_id, quantity) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$cart_id, $key, $product_id, $variant_id, $quantity]);
        }
    }
    
    private function getUserCartId() {
        $stmt = $this->db->prepare("SELECT id FROM carts WHERE user_id = ?");
        $stmt->execute([currentUserId()]);
        $cart = $stmt->fetch();
        
        if ($cart) {
            return $cart['id'];
        }
        
        $this->db->prepare("INSERT INTO carts (user_id) VALUES (?)")->execute([currentUserId()]);
        return $this->db->lastInsertId();
    }
}

$cart = new CartHelper();