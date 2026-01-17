<?php include 'app/views/shares/header.php'; ?>

<style>
  body {
    font-family: 'Poppins', sans-serif;
    background: #f8f9fa; /* Nền xám nhạt như danh sách */
  }

  /* Container chính */
  .cart-container {
    padding-top: 3rem;
    padding-bottom: 3rem;
  }

  /* Tiêu đề */
  .cart-container h1 {
    color: #ff6200; /* Màu cam chính */
    font-weight: 600;
    text-align: center;
    margin-bottom: 1.5rem;
  }

  /* Card giỏ hàng */
  .cart-card {
    background: white;
    border-radius: 1rem; /* Bo góc như card sản phẩm */
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); /* Shadow nhẹ */
    border: none;
    transition: transform 0.3s, box-shadow 0.3s;
  }

  .cart-card:hover {
    transform: translateY(-5px); /* Hiệu ứng hover như danh sách */
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.15);
  }

  /* Card header */
  .cart-card .card-header {
    background: #ff6200; /* Màu cam chính */
    color: white;
    border-radius: 1rem 1rem 0 0; /* Bo góc trên */
    padding: 1rem;
    font-weight: 600;
  }

  /* List item */
  .list-group-item {
    border: none;
    padding: 1.5rem;
    border-bottom: 1px solid #ddd; /* Đường viền giữa các item */
  }

  .list-group-item:last-child {
    border-bottom: none; /* Bỏ đường viền cho item cuối */
  }

  /* Hình ảnh sản phẩm */
  .product-image {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 0.5rem;
  }

  /* Tên sản phẩm */
  .product-name {
    color: #ff6200; /* Màu cam chính */
    font-weight: 600;
    margin-bottom: 0.5rem;
  }

  /* Giá và số lượng */
  .product-price {
    color: #6c757d; /* Màu xám như text-muted */
    margin-bottom: 0.5rem;
  }

  /* Nút tăng/giảm số lượng */
  .btn-quantity {
    background-color: #ff6200; /* Màu cam chính */
    color: white;
    border-radius: 50%; /* Hình tròn */
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    font-size: 1rem;
  }

  .btn-quantity:hover {
    background-color: #e55a00; /* Hover cam đậm */
  }

  /* Nút xóa */
  .btn-remove {
    background-color: #ff6200; /* Màu cam chính */
    color: white;
    border-radius: 999px; /* Bo tròn như nút trong danh sách */
    padding: 0.5rem 1rem;
    font-weight: 600;
  }

  .btn-remove:hover {
    background-color: #e55a00; /* Hover cam đậm */
  }

  /* Tổng tiền */
  .total-price {
    color: #ff6200; /* Màu cam chính */
    font-weight: 600;
    text-align: right;
    margin-top: 1.5rem;
  }

  /* Nút hành động */
  .btn-continue {
    background-color: #6c757d; /* Màu xám như nút reset */
    color: white;
    border-radius: 999px;
    padding: 0.75rem 2rem;
    font-weight: 600;
  }

  .btn-continue:hover {
    background-color: #5a6268; /* Hover xám đậm */
  }

  .btn-clear {
    background-color: #ff6200; /* Màu cam chính */
    color: white;
    border-radius: 999px;
    padding: 0.75rem 2rem;
    font-weight: 600;
  }

  .btn-clear:hover {
    background-color: #e55a00; /* Hover cam đậm */
  }

  .btn-checkout {
    background-color: #ff6200; /* Màu cam chính */
    color: white;
    border-radius: 999px;
    padding: 0.75rem 2rem;
    font-weight: 600;
  }

  .btn-checkout:hover {
    background-color: #e55a00; /* Hover cam đậm */
  }

  /* Thông báo giỏ hàng trống */
  .alert-info {
    background-color: #d1ecf1; /* Màu xanh nhạt Bootstrap */
    color: #0c5460;
    border-radius: 0.5rem;
    text-align: center;
    margin-bottom: 1.5rem;
  }
</style>

<div class="container cart-container">
  <h1 class="text-center mb-4">Giỏ hàng của bạn</h1>

  <?php if (!empty($cart)): ?>
    <div class="card cart-card">
      <div class="card-header">
        <h4 class="mb-0">Chi tiết giỏ hàng</h4>
      </div>
      <ul class="list-group list-group-flush">
        <?php foreach ($cart as $id => $item): ?>
          <li class="list-group-item d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
              <div class="me-3">
                <?php if ($item['image']): ?>
                  <img src="/webbanhang/<?php echo htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8'); ?>" 
                       alt="Product Image" 
                       class="product-image">
                <?php endif; ?>
              </div>
              
              <div class="flex-grow-1">
                <h5 class="product-name">
                  <?php echo htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8'); ?>
                </h5>
                <p class="product-price mb-1">
                  Giá: <?php echo number_format($item['price'], 0, ',', '.'); ?> VND
                </p>
                
                <div class="d-flex align-items-center">
                  <form action="/webbanhang/Product/updateCart" method="POST" class="me-2">
                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                    <input type="hidden" name="action" value="decrease">
                    <button type="submit" class="btn btn-quantity">-</button>
                  </form>
                  
                  <span class="mx-1 fw-bold">
                    <?php echo htmlspecialchars($item['quantity'], ENT_QUOTES, 'UTF-8'); ?>
                  </span>
                  
                  <form action="/webbanhang/Product/updateCart" method="POST" class="ms-2">
                    <input type="hidden" name="id" value="<?php echo $id; ?>">
                    <input type="hidden" name="action" value="increase">
                    <button type="submit" class="btn btn-quantity">+</button>
                  </form>
                </div>
              </div>
            </div>

            <form action="/webbanhang/Product/removeCartItem" method="POST">
              <input type="hidden" name="id" value="<?php echo $id; ?>">
              <button type="submit" class="btn btn-remove">
                <i class="fas fa-trash-alt me-1"></i> Xoá
              </button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <?php
      $total = 0;
      foreach ($cart as $item) {
        $total += $item['price'] * $item['quantity'];
      }
    ?>
    <div class="total-price">
      <h4>Tổng tiền: <?php echo number_format($total, 0, ',', '.'); ?> VND</h4>
    </div>

  <?php else: ?>
    <div class="alert alert-info">
      Giỏ hàng của bạn đang trống.
    </div>
  <?php endif; ?>

  <div class="d-flex justify-content-between mt-4">
    <a href="/webbanhang/Product" class="btn btn-continue">
      <i class="fas fa-arrow-left me-1"></i> Tiếp tục mua sắm
    </a>
    <div class="d-flex gap-2">
      <a href="/webbanhang/Product/clearCart" class="btn btn-clear">
        <i class="fas fa-trash me-1"></i> Xoá giỏ hàng
      </a>
      <a href="/webbanhang/Product/checkout" class="btn btn-checkout">
        <i class="fas fa-credit-card me-1"></i> Thanh toán
      </a>
    </div>
  </div>
</div>

<?php include 'app/views/shares/footer.php'; ?>