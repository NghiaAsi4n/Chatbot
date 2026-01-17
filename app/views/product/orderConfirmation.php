<?php include 'app/views/shares/header.php'; ?>

<style>
  body {
    font-family: 'Poppins', sans-serif;
    background: #f8f9fa; /* Nền xám nhạt như danh sách */
  }

  /* Container chính */
  .confirmation-container {
    padding-top: 3rem;
    padding-bottom: 3rem;
  }

  /* Card xác nhận */
  .confirmation-card {
    background: white; /* Nền trắng thay vì trong suốt */
    border-radius: 1rem; /* Bo góc như card sản phẩm */
    padding: 2rem;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); /* Shadow nhẹ */
    border: none;
    transition: transform 0.3s, box-shadow 0.3s;
  }

  .confirmation-card:hover {
    transform: translateY(-5px); /* Hiệu ứng hover như danh sách */
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.15);
  }

  /* Tiêu đề */
  .confirmation-card h1 {
    color: #ff6200; /* Màu cam chính */
    font-weight: 600;
    text-align: center;
    margin-bottom: 1.5rem;
  }

  /* Văn bản phụ */
  .confirmation-card .lead {
    color: #6c757d; /* Màu xám như text-muted */
    text-align: center;
    margin-bottom: 1.5rem;
  }

  /* Icon check */
  .check-icon {
    font-size: 5rem;
    color: #28a745; /* Giữ màu xanh success cho icon */
  }

  /* Nút tiếp tục mua sắm */
  .btn-continue {
    background-color: #ff6200; /* Màu cam chính */
    border: none;
    color: white;
    font-weight: bold;
    border-radius: 999px; /* Bo tròn như nút trong danh sách */
    padding: 0.75rem 2rem;
  }

  .btn-continue:hover {
    background-color: #e55a00; /* Hover cam đậm */
  }
</style>

<section class="confirmation-container">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-md-8 col-lg-6">
        <div class="confirmation-card text-center">
          <i class="fas fa-check-circle check-icon mb-3"></i>
          <h1 class="mb-4 fw-bold">Xác nhận đơn hàng</h1>
          <p class="lead mb-4">
            Cảm ơn bạn đã đặt hàng. Đơn hàng của bạn đã được xử lý thành công.
          </p>
          <a href="/webbanhang/Product" class="btn btn-continue btn-lg">
            <i class="fas fa-shopping-bag me-1"></i> Tiếp tục mua sắm
          </a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include 'app/views/shares/footer.php'; ?>