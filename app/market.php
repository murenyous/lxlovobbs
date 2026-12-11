<?php

function ensure_market_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    db()->exec(
        "CREATE TABLE IF NOT EXISTS market_products (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            seller_id INT UNSIGNED NOT NULL DEFAULT 0,
            official TINYINT(1) NOT NULL DEFAULT 0,
            title VARCHAR(120) NOT NULL,
            description TEXT,
            price INT UNSIGNED NOT NULL DEFAULT 0,
            stock INT UNSIGNED NOT NULL DEFAULT 1,
            image VARCHAR(255) NOT NULL DEFAULT '',
            requires_name TINYINT(1) NOT NULL DEFAULT 0,
            requires_phone TINYINT(1) NOT NULL DEFAULT 0,
            requires_address TINYINT(1) NOT NULL DEFAULT 0,
            ai_status ENUM('pending','approved','rejected','error') NOT NULL DEFAULT 'pending',
            ai_reason VARCHAR(500) NOT NULL DEFAULT '',
            status ENUM('pending','active','rejected','removed','soldout') NOT NULL DEFAULT 'pending',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_status (status, official, created_at),
            KEY idx_seller (seller_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    db()->exec(
        "CREATE TABLE IF NOT EXISTS market_orders (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            product_id BIGINT UNSIGNED NOT NULL,
            buyer_id INT UNSIGNED NOT NULL,
            seller_id INT UNSIGNED NOT NULL DEFAULT 0,
            quantity INT UNSIGNED NOT NULL DEFAULT 1,
            unit_price INT UNSIGNED NOT NULL DEFAULT 0,
            total INT UNSIGNED NOT NULL DEFAULT 0,
            buyer_name VARCHAR(80) NOT NULL DEFAULT '',
            buyer_phone VARCHAR(40) NOT NULL DEFAULT '',
            buyer_address VARCHAR(255) NOT NULL DEFAULT '',
            note VARCHAR(255) NOT NULL DEFAULT '',
            status ENUM('pending','shipped','completed','cancelled') NOT NULL DEFAULT 'pending',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_buyer (buyer_id, created_at),
            KEY idx_seller (seller_id, created_at),
            KEY idx_product (product_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    db()->exec(
        "CREATE TABLE IF NOT EXISTS market_reports (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            product_id BIGINT UNSIGNED NOT NULL,
            reporter_id INT UNSIGNED NOT NULL,
            reason VARCHAR(500) NOT NULL DEFAULT '',
            status ENUM('pending','resolved','rejected') NOT NULL DEFAULT 'pending',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_product (product_id),
            KEY idx_status (status, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

function market_report(int $userId, int $productId, string $reason): array
{
    if (!market_product($productId)) {
        return [false, '商品不存在。'];
    }
    $reason = trim($reason);
    if (mb_strlen($reason) < 3 || mb_strlen($reason) > 500) {
        return [false, '举报原因需为 3-500 个字符。'];
    }
    db_exec('INSERT INTO market_reports (product_id, reporter_id, reason) VALUES (?, ?, ?)', [$productId, $userId, $reason]);
    return [true, '举报已提交。'];
}

function market_products(bool $official = false, bool $includeSold = false): array
{
    $where = $official ? 'p.official = 1' : 'p.official = 0';
    if (!$includeSold) {
        $where .= " AND p.status = 'active' AND p.stock > 0";
    }
    return db_all(
        "SELECT p.*, u.username, u.avatar, u.vip_type, u.vip_expires_at
         FROM market_products p LEFT JOIN users u ON u.id = p.seller_id
         WHERE {$where} ORDER BY p.id DESC LIMIT 100"
    );
}

function market_product(int $id): ?array
{
    return db_one(
        'SELECT p.*, u.username, u.avatar, u.vip_type, u.vip_expires_at
         FROM market_products p LEFT JOIN users u ON u.id = p.seller_id WHERE p.id = ?',
        [$id]
    );
}

function market_ai_review(int $productId): array
{
    $product = market_product($productId);
    if (!$product) {
        return [false, '商品不存在。'];
    }
    $url = trim((string) setting('ai_api_url', 'https://api.deepseek.com/chat/completions'));
    $key = trim((string) setting('ai_api_key', ''));
    $model = trim((string) setting('ai_model', 'deepseek-chat'));
    if ($url === '' || $key === '' || $model === '') {
        db_exec("UPDATE market_products SET ai_status = 'error', ai_reason = 'AI 未配置', status = 'pending' WHERE id = ?", [$productId]);
        return [false, 'AI 审核未配置，商品已进入人工审核。'];
    }
    $payload = [
        'model' => $model,
        'messages' => [
            ['role' => 'system', 'content' => '你是二手交易平台审核员。判断商品是否合规：禁止违法、色情、暴力、诈骗、虚拟账号交易、盗版、个人隐私数据、金融账号、药品和危险品。只返回 JSON：{"approved":true或false,"reason":"简短原因"}。'],
            ['role' => 'user', 'content' => '标题：' . $product['title'] . "\n价格：" . $product['price'] . " 金币\n描述：" . mb_substr((string) $product['description'], 0, 4000)],
        ],
        'temperature' => 0,
        'max_tokens' => 200,
        'stream' => false,
    ];
    $response = ai_http_json($url, $payload, $key, (int) setting('ai_timeout', 15));
    if (!$response['ok']) {
        db_exec("UPDATE market_products SET ai_status = 'error', ai_reason = ?, status = 'pending' WHERE id = ?", [mb_substr('AI 审核失败：' . $response['error'], 0, 500), $productId]);
        return [false, 'AI 审核暂不可用，商品已进入人工审核。'];
    }
    $data = json_decode((string) $response['body'], true);
    $content = (string) ($data['choices'][0]['message']['content'] ?? '');
    $json = null;
    if (preg_match('/\{.*\}/s', $content, $match)) {
        $json = json_decode($match[0], true);
    }
    $approved = is_array($json) ? (bool) ($json['approved'] ?? false) : false;
    $reason = is_array($json) ? trim((string) ($json['reason'] ?? '')) : 'AI 返回格式无法解析';
    $status = $approved ? 'active' : 'rejected';
    db_exec(
        'UPDATE market_products SET ai_status = ?, ai_reason = ?, status = ? WHERE id = ?',
        [$approved ? 'approved' : 'rejected', mb_substr($reason, 0, 500), $status, $productId]
    );
    return [$approved, $approved ? '审核通过。' : ('审核未通过：' . $reason)];
}

function market_create_product(int $sellerId, array $data, bool $official = false): array
{
    $title = trim((string) ($data['title'] ?? ''));
    $description = trim((string) ($data['description'] ?? ''));
    $price = (int) ($data['price'] ?? 0);
    $stock = max(1, min(9999, (int) ($data['stock'] ?? 1)));
    $image = trim((string) ($data['image'] ?? ''));
    if (mb_strlen($title) < 2 || mb_strlen($title) > 120) {
        return [false, '商品标题需为 2-120 个字符。'];
    }
    if (mb_strlen($description) < 1 || mb_strlen($description) > 5000) {
        return [false, '商品描述不能为空，最多 5000 个字符。'];
    }
    if ($price < 1 || $price > 10000000) {
        return [false, '价格需为 1-10000000 金币。'];
    }
    $id = db_insert(
        'INSERT INTO market_products
         (seller_id, official, title, description, price, stock, image, requires_name, requires_phone, requires_address, ai_status, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $official ? 0 : $sellerId,
            $official ? 1 : 0,
            mb_substr($title, 0, 120),
            $description,
            $price,
            $stock,
            mb_substr($image, 0, 255),
            !empty($data['requires_name']) ? 1 : 0,
            !empty($data['requires_phone']) ? 1 : 0,
            !empty($data['requires_address']) ? 1 : 0,
            $official ? 'approved' : 'pending',
            $official ? 'active' : 'pending',
        ]
    );
    if (!$official) {
        market_ai_review((int) $id);
    }
    return [true, $official ? '官方商品已上架。' : '商品已提交审核。', (int) $id];
}

function market_order_create(int $buyerId, int $productId, array $data): array
{
    $product = market_product($productId);
    if (!$product || $product['status'] !== 'active' || (int) $product['stock'] < 1) {
        return [false, '商品不存在或已售罄。'];
    }
    if ((int) $product['seller_id'] === $buyerId) {
        return [false, '不能购买自己的商品。'];
    }
    $quantity = max(1, min((int) $product['stock'], (int) ($data['quantity'] ?? 1)));
    $name = trim((string) ($data['buyer_name'] ?? ''));
    $phone = trim((string) ($data['buyer_phone'] ?? ''));
    $address = trim((string) ($data['buyer_address'] ?? ''));
    if ((int) $product['requires_name'] === 1 && $name === '') {
        return [false, '请填写收货人姓名。'];
    }
    if ((int) $product['requires_phone'] === 1 && !preg_match('/^[0-9+\-\s]{5,40}$/', $phone)) {
        return [false, '请填写有效手机号。'];
    }
    if ((int) $product['requires_address'] === 1 && mb_strlen($address) < 5) {
        return [false, '请填写完整收货地址。'];
    }
    $total = (int) $product['price'] * $quantity;
    $buyer = db_one('SELECT * FROM users WHERE id = ?', [$buyerId]);
    if (!$buyer || (int) $buyer['coins'] < $total) {
        return [false, '金币不足。'];
    }
    $orderId = 0;
    db()->beginTransaction();
    try {
        $fresh = db_one('SELECT stock, status FROM market_products WHERE id = ? FOR UPDATE', [$productId]);
        if (!$fresh || $fresh['status'] !== 'active' || (int) $fresh['stock'] < $quantity) {
            throw new RuntimeException('商品库存不足。');
        }
        $deducted = db_exec('UPDATE users SET coins = coins - ? WHERE id = ? AND coins >= ?', [$total, $buyerId, $total]);
        if ($deducted < 1) {
            throw new RuntimeException('金币不足。');
        }
        db_exec('UPDATE market_products SET stock = stock - ? WHERE id = ?', [$quantity, $productId]);
        if ((int) $fresh['stock'] - $quantity <= 0) {
            db_exec("UPDATE market_products SET status = 'soldout' WHERE id = ?", [$productId]);
        }
        $orderId = db_insert(
            'INSERT INTO market_orders
             (product_id, buyer_id, seller_id, quantity, unit_price, total, buyer_name, buyer_phone, buyer_address, note)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$productId, $buyerId, (int) $product['seller_id'], $quantity, (int) $product['price'], $total, mb_substr($name, 0, 80), mb_substr($phone, 0, 40), mb_substr($address, 0, 255), mb_substr(trim((string) ($data['note'] ?? '')), 0, 255)]
        );
        db()->commit();
    } catch (Throwable $exception) {
        db()->rollBack();
        return [false, $exception->getMessage()];
    }
    if ((int) $product['seller_id'] > 0) {
        notify_user(
            (int) $product['seller_id'],
            $buyerId,
            'market',
            $buyer['username'] . ' 购买了你的商品《' . $product['title'] . '》，请及时处理。',
            url('shop', ['tab' => 'orders']),
            '你有一笔新订单',
            '新订单',
            $buyer['username'] . ' 购买了《' . $product['title'] . '》，订单金额 ' . $total . ' 金币。',
            true
        );
    }
    audit_log('market', 'order.create', '购买商品《' . $product['title'] . '》，订单 #' . $orderId, 'market_order', $orderId, $buyerId);
    return [true, '下单成功，金币已托管。'];
}

function market_orders_for(int $userId): array
{
    return db_all(
        "SELECT o.*, p.title, p.image, p.official, b.username AS buyer_name_user, s.username AS seller_name_user
         FROM market_orders o
         JOIN market_products p ON p.id = o.product_id
         JOIN users b ON b.id = o.buyer_id
         LEFT JOIN users s ON s.id = o.seller_id
         WHERE o.buyer_id = ? OR o.seller_id = ?
         ORDER BY o.id DESC LIMIT 100",
        [$userId, $userId]
    );
}

function market_order_action(int $userId, int $orderId, string $action): array
{
    $order = db_one('SELECT * FROM market_orders WHERE id = ?', [$orderId]);
    if (!$order) {
        return [false, '订单不存在。'];
    }
    $isSeller = (int) $order['seller_id'] === $userId;
    $isBuyer = (int) $order['buyer_id'] === $userId;
    if ($action === 'ship') {
        if (!$isSeller || $order['status'] !== 'pending') {
            return [false, '订单状态不允许发货。'];
        }
        db_exec("UPDATE market_orders SET status = 'shipped' WHERE id = ?", [$orderId]);
        notify_user((int) $order['buyer_id'], $userId, 'market', '你的订单 #' . $orderId . ' 已发货。', url('shop', ['tab' => 'orders']), '订单已发货', '订单已发货', '卖家已发货，请注意查收。', true);
        return [true, '已标记发货。'];
    }
    if ($action === 'receive') {
        if (!$isBuyer || $order['status'] !== 'shipped') {
            return [false, '订单状态不允许确认收货。'];
        }
        db()->beginTransaction();
        try {
            db_exec("UPDATE market_orders SET status = 'completed' WHERE id = ?", [$orderId]);
            if ((int) $order['seller_id'] > 0) {
                db_exec('UPDATE users SET coins = coins + ? WHERE id = ?', [(int) $order['total'], (int) $order['seller_id']]);
            }
            db()->commit();
        } catch (Throwable $exception) {
            db()->rollBack();
            return [false, '确认收货失败。'];
        }
        if ((int) $order['seller_id'] > 0) {
            notify_user((int) $order['seller_id'], $userId, 'market', '订单 #' . $orderId . ' 买家已确认收货，' . (int) $order['total'] . ' 金币已到账。', url('shop', ['tab' => 'orders']), '订单已完成', '订单已完成', '买家已确认收货，交易完成。', true);
        }
        return [true, '已确认收货。'];
    }
    if ($action === 'cancel') {
        if (!$isBuyer || $order['status'] !== 'pending') {
            return [false, '订单状态不允许取消。'];
        }
        db()->beginTransaction();
        try {
            db_exec("UPDATE market_orders SET status = 'cancelled' WHERE id = ?", [$orderId]);
            db_exec('UPDATE users SET coins = coins + ? WHERE id = ?', [(int) $order['total'], (int) $order['buyer_id']]);
            db_exec('UPDATE market_products SET stock = stock + ? WHERE id = ?', [(int) $order['quantity'], (int) $order['product_id']]);
            db_exec("UPDATE market_products SET status = 'active' WHERE id = ? AND status = 'soldout'", [(int) $order['product_id']]);
            db()->commit();
        } catch (Throwable $exception) {
            db()->rollBack();
            return [false, '取消订单失败。'];
        }
        return [true, '订单已取消，金币已退回。'];
    }
    return [false, '未知操作。'];
}
