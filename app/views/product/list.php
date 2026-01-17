<?php include 'app/views/shares/header.php'; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Danh sách sản phẩm</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: #f8f9fa;
    }
    .hero-banner {
      background: linear-gradient(to right, #ff6200, #fd9e40);
      color: white;
      padding: 2rem;
      border-radius: 0.5rem;
      text-align: center;
      margin: 2rem 0;
    }
    .product-card {
      border: none;
      border-radius: 1rem;
      overflow: hidden;
      transition: transform 0.3s, box-shadow 0.3s;
      height: 100%;
      display: flex;
      flex-direction: column;
    }
    .product-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 6px 18px rgba(0,0,0,0.15);
    }
    .card-body {
      flex-grow: 1;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }
    .card-title a {
      color: #ff6200;
      font-weight: bold;
      text-decoration: none;
    }
    .card-title a:hover {
      color: #e55a00;
      text-decoration: underline;
    }
    .btn-custom {
      background-color: #ff6200;
      color: white;
      border-radius: 999px;
      font-weight: bold;
    }
    .btn-custom:hover {
      background-color: #e55a00;
    }
    .btn-reset {
      background-color: #6c757d;
      color: white;
      border-radius: 999px;
      font-weight: bold;
    }
    .btn-reset:hover {
      background-color: #5a6268;
    }
    .filter-section {
      background: white;
      padding: 1rem;
      border-radius: 0.5rem;
      margin-bottom: 1rem;
    }
    .product-image {
      width: 100%;
      height: 200px;
      object-fit: cover;
      border-bottom: 1px solid #ddd;
    }
  </style>
</head>
<body>
  <div class="container">
    <div class="hero-banner">
      <h1>Sản phẩm điện tử</h1>
      <p>Khám phá các sản phẩm công nghệ mới nhất!</p>
    </div>

    <!-- Thanh tìm kiếm và bộ lọc -->
    <div class="filter-section">
      <form method="GET" action="/webbanhang/Product/index" class="row align-items-center">
        <div class="col-md-6 mb-3">
          <input type="text" name="search" class="form-control" placeholder="Tìm kiếm sản phẩm..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
        </div>
        <div class="col-md-3 mb-3">
          <select name="brand" class="form-select">
            <option value="">Tất cả thương hiệu</option>
            <?php
            $controller = new ProductController();
            $brands = $controller->getAvailableBrands();
            foreach ($brands as $b) {
              $selected = ($_GET['brand'] ?? '') === $b ? 'selected' : '';
              echo "<option value='$b' $selected>$b</option>";
            }
            ?>
          </select>
        </div>
        <div class="col-md-3 mb-3 d-flex gap-2">
          <button type="submit" class="btn btn-custom w-100">Lọc</button>
          <a href="/webbanhang/Product/index" class="btn btn-reset w-100">Xóa bộ lọc</a>
        </div>
      </form>
    </div>

    <!-- Nút điều hướng -->
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div>
        <?php if (SessionHelper::isAdmin()): ?>
          <a href="/webbanhang/Product/add" class="btn btn-success btn-rounded me-2">
            <i class="fas fa-plus-circle me-1"></i> Thêm sản phẩm mới
          </a>
          <a href="/webbanhang/Category/add" class="btn btn-primary btn-rounded">
            <i class="fas fa-plus-circle me-1"></i> Thêm danh mục
          </a>
        <?php endif; ?>
      </div>
      <div class="d-flex gap-2">
        <a href="/webbanhang/Product/cart" class="btn btn-outline-primary btn-rounded">
          <i class="fas fa-shopping-cart me-1"></i> Xem giỏ hàng
        </a>
        <?php if (isset($_SESSION['last_order_code']) && SessionHelper::isLoggedIn()): ?>
          <a href="/webbanhang/Product/myOrders" class="btn btn-secondary btn-rounded">
            Xem đơn hàng
          </a>
        <?php endif; ?>
        <?php if (SessionHelper::isAdmin()): ?>
          <a href="/webbanhang/Product/viewChatLog" class="btn btn-dark btn-rounded">
            <i class="fas fa-comments me-1"></i> Xem log hội thoại
          </a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Danh sách sản phẩm -->
    <div class="row">
      <?php if (!empty($products)): ?>
        <?php foreach ($products as $product): ?>
          <div class="col-md-4 mb-4">
            <div class="product-card h-100">
              
              <div class="card-body">
                <h5 class="card-title">
                  <a href="/webbanhang/Product/show/<?php echo $product->id; ?>">
                    <?php echo htmlspecialchars($product->name, ENT_QUOTES, 'UTF-8'); ?>
                  </a>
                </h5>
                <p class="card-text text-muted">
                  <?php echo nl2br(htmlspecialchars($product->description, ENT_QUOTES, 'UTF-8')); ?>
                </p>
                <p class="fw-bold mb-1">
                  Giá: <?php echo number_format($product->price, 0, ',', '.'); ?> VND
                </p>
                <p class="text-muted mb-1">
                  Thương hiệu: <?php echo htmlspecialchars($product->brand ?? 'Đang cập nhật', ENT_QUOTES, 'UTF-8'); ?>
                </p>
                <span class="badge bg-info text-dark">
                  Danh mục: <?php echo htmlspecialchars($product->category_name, ENT_QUOTES, 'UTF-8'); ?>
                </span>
              </div>
              <div class="card-footer">
                <div class="d-flex flex-column gap-2">
                  <a href="/webbanhang/Product/addToCart/<?php echo $product->id; ?>" class="btn btn-custom btn-sm btn-rounded">
                    <i class="fas fa-cart-plus me-1"></i> Thêm vào giỏ
                  </a>
                  <?php if (SessionHelper::isAdmin()): ?>
                    <a href="/webbanhang/Product/edit/<?php echo $product->id; ?>" class="btn btn-warning btn-sm btn-rounded text-white">
                      <i class="fas fa-edit me-1"></i> Sửa
                    </a>
                    <a href="/webbanhang/Product/delete/<?php echo $product->id; ?>" class="btn btn-danger btn-sm btn-rounded delete-btn">
                      <i class="fas fa-trash me-1"></i> Xóa
                    </a>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="alert alert-info text-center">
          Không tìm thấy sản phẩm nào.
        </div>
      <?php endif; ?>
    </div>

    <!-- Phân trang -->
    <?php if ($totalPages > 1): ?>
      <nav aria-label="Page navigation">
        <ul class="pagination justify-content-center">
          <li class="page-item <?php echo $currentPage === 1 ? 'disabled' : ''; ?>">
            <a class="page-link" href="/webbanhang/Product/index?search=<?php echo urlencode($_GET['search'] ?? ''); ?>&brand=<?php echo urlencode($_GET['brand'] ?? ''); ?>&page=<?php echo $currentPage - 1; ?>">Trước</a>
          </li>
          <?php
          $startPage = max(1, $currentPage - 2);
          $endPage = min($totalPages, $currentPage + 2);
          for ($i = $startPage; $i <= $endPage; $i++): ?>
            <li class="page-item <?php echo $currentPage === $i ? 'active' : ''; ?>">
              <a class="page-link" href="/webbanhang/Product/index?search=<?php echo urlencode($_GET['search'] ?? ''); ?>&brand=<?php echo urlencode($_GET['brand'] ?? ''); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
            </li>
          <?php endfor; ?>
          <li class="page-item <?php echo $currentPage === $totalPages ? 'disabled' : ''; ?>">
            <a class="page-link" href="/webbanhang/Product/index?search=<?php echo urlencode($_GET['search'] ?? ''); ?>&brand=<?php echo urlencode($_GET['brand'] ?? ''); ?>&page=<?php echo $currentPage + 1; ?>">Sau</a>
          </li>
        </ul>
      </nav>
    <?php endif; ?>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
<?php include 'app/views/shares/footer.php'; ?>