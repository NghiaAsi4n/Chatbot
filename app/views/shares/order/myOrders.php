<?php include __DIR__ . '/../header.php'; ?>

<h2>Danh sách đơn hàng của bạn</h2>

<?php if (empty($orders)): ?>
    <p>Bạn chưa có đơn hàng nào hoặc đơn hàng đã giao hết.</p>
<?php else: ?>
    <ul>
    <?php foreach ($orders as $o): ?>
    <?php 
        if (strpos(strtolower($o['status']), 'đã giao') !== false) {
            continue;
        }

        $now = date('Y-m-d H:i:s');
        if (!empty($o['delivery_date']) && $o['delivery_date'] < $now) {
            continue;
        }
    ?>
    <li>
        Mã đơn hàng: <?= htmlspecialchars($o['order_code']) ?><br>
    </li>
    <hr>
<?php endforeach; ?>

    </ul>
<?php endif; ?>

<?php include __DIR__ . '/../footer.php'; ?>
