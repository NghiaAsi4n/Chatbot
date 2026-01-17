<?php include 'app/views/shares/header.php'; ?>

<style>
  .product-card {
    border: none;
    border-radius: 1rem;
    overflow: hidden;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
    background: white;
  }
  .card-body {
    padding: 2rem;
  }
  .card-title {
    color: #ff6200;
    font-weight: bold;
  }
  .card-text {
    color: #333;
  }
  .price {
    font-size: 1.25rem;
    color: #e55a00;
  }
  .product-detail {
    color: #555;
    font-size: 0.95rem;
    margin-bottom: 0.5rem;
  }
  .btn-custom {
    background-color: #ff6200;
    color: white;
    border-radius: 999px;
    font-weight: bold;
    padding: 0.5rem 1.5rem;
  }
  .btn-custom:hover {
    background-color: #e55a00;
  }
  .btn-back {
    background-color: #6c757d;
    color: white;
    border-radius: 999px;
    font-weight: bold;
    padding: 0.5rem 1.5rem;
  }
  .btn-back:hover {
    background-color: #5a6268;
  }
</style>

<div class="container mt-5">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="product-card">
        <div class="card-body">
          <h2 class="card-title"><?php echo htmlspecialchars($product->name, ENT_QUOTES, 'UTF-8'); ?></h2>
          <p class="card-text">
            <?php echo nl2br(htmlspecialchars($product->description ?? 'Không có mô tả', ENT_QUOTES, 'UTF-8')); ?>
          </p>
          <p class="fw-bold price">
            Giá: <?php echo number_format($product->price, 0, ',', '.'); ?> VND
          </p>
          <p class="product-detail">
            Thương hiệu: <?php echo htmlspecialchars($product->brand ?? 'Đang cập nhật', ENT_QUOTES, 'UTF-8'); ?>
          </p>
          <p class="product-detail">
            Danh mục: <?php echo htmlspecialchars($product->category_name ?? 'Chưa có', ENT_QUOTES, 'UTF-8'); ?>
          </p>

          <div class="text-center mt-3">
            <a href="/webbanhang/Product/addToCart/<?php echo $product->id; ?>"
               class="btn btn-custom">
              <i class="fas fa-cart-plus me-1"></i> Thêm vào giỏ hàng
            </a>
          </div>
        </div>

        <div class="card-footer text-center">
          <a href="/webbanhang/Product" class="btn btn-back">
            Quay lại danh sách sản phẩm
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include 'app/views/shares/footer.php'; ?>