<h2>📦 Thông tin đơn hàng: <?php echo $order['order_code']; ?></h2>
<p><strong>Khách hàng:</strong> <?php echo $order['name']; ?></p>
<p><strong>SĐT:</strong> <?php echo $order['phone']; ?></p>
<p><strong>Địa chỉ:</strong> <?php echo $order['address']; ?></p>
<p><strong>Trạng thái:</strong> <?php echo $order['status']; ?></p>
<p><strong>Ngày giao dự kiến:</strong> <?php echo $order['delivery_date']; ?></p>

<h3>🧾 Danh sách sản phẩm:</h3>
<ul>
    <?php foreach ($items as $item): ?>
        <li><?php echo $item['name']; ?> - SL: <?php echo $item['quantity']; ?> - Đơn giá: <?php echo number_format($item['price'], 0, ',', '.'); ?>đ</li>
    <?php endforeach; ?>
</ul>
