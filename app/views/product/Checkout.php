<?php include 'app/views/shares/header.php'; ?>

<style>
  body {
    font-family: 'Poppins', sans-serif;
    background: #f8f9fa; /* Nền xám nhạt như danh sách */
  }

  /* Container chính */
  .checkout-container {
    padding-top: 3rem;
    padding-bottom: 3rem;
  }

  /* Card thanh toán */
  .checkout-card {
    background: white;
    border-radius: 1rem; /* Bo góc như card sản phẩm */
    padding: 2rem;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); /* Shadow nhẹ */
    border: none;
    transition: transform 0.3s, box-shadow 0.3s;
  }

  .checkout-card:hover {
    transform: translateY(-5px); /* Hiệu ứng hover như danh sách */
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.15);
  }

  /* Tiêu đề */
  .checkout-card h1 {
    color: #ff6200; /* Màu cam chính */
    font-weight: 600;
    text-align: center;
    margin-bottom: 1.5rem;
  }

  /* Label */
  .checkout-card .form-label {
    font-weight: 600;
    color: #333; /* Màu chữ đậm */
  }

  /* Input và textarea */
  .form-control, .form-select {
    border-radius: 0.5rem;
    font-size: 1rem;
  }

  /* Nút thanh toán */
  .btn-checkout {
    background-color: #ff6200; /* Màu cam chính */
    border: none;
    color: white;
    font-weight: bold;
    width: 100%;
    border-radius: 999px; /* Bo tròn như nút trong danh sách */
    padding: 0.75rem;
  }

  .btn-checkout:hover {
    background-color: #e55a00; /* Hover cam đậm */
  }

  /* Nút quay lại */
  .btn-back {
    background-color: #6c757d; /* Màu xám như nút reset */
    color: white;
    border-radius: 999px;
    width: 100%;
    padding: 0.75rem;
  }

  .btn-back:hover {
    background-color: #5a6268; /* Hover xám đậm */
  }

  /* Thông báo lỗi (nếu có) */
  .alert-danger {
    background-color: #f8d7da; /* Đỏ nhạt Bootstrap */
    color: #721c24; /* Đỏ đậm */
    border-radius: 0.5rem;
    margin-bottom: 1rem;
  }
</style>

<section class="checkout-container">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-md-6">
        <div class="checkout-card">
          <h1 class="text-center mb-4">Thanh toán</h1>

          <form method="POST" action="/webbanhang/Product/processCheckout" class="needs-validation" novalidate>
            <div class="mb-3">
              <label for="name" class="form-label">Họ tên:</label>
              <input type="text" id="name" name="name" class="form-control" required>
              <div class="invalid-feedback">Vui lòng nhập họ tên.</div>
            </div>

            <div class="mb-3">
              <label for="phone" class="form-label">Số điện thoại:</label>
              <input type="text" id="phone" name="phone" class="form-control" required>
              <div class="invalid-feedback">Vui lòng nhập số điện thoại.</div>
            </div>

            <div class="mb-3">
              <label for="address" class="form-label">Địa chỉ:</label>
              <textarea id="address" name="address" class="form-control" rows="3" required></textarea>
              <div class="invalid-feedback">Vui lòng nhập địa chỉ.</div>
            </div>

            <div class="d-grid">
              <button type="submit" class="btn btn-checkout btn-lg">
                <i class="fas fa-credit-card me-1"></i> Thanh toán
              </button>
            </div>
          </form>

          <div class="text-center mt-3">
            <a href="/webbanhang/Product/cart" class="btn btn-back">
              <i class="fas fa-arrow-left me-1"></i> Quay lại giỏ hàng
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include 'app/views/shares/footer.php'; ?>

<script>
  // Bootstrap validation
  (function () {
    'use strict';
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(form => {
      form.addEventListener('submit', event => {
        if (!form.checkValidity()) {
          event.preventDefault();
          event.stopPropagation();
        }
        form.classList.add('was-validated');
      }, false);
    });
  })();
</script>