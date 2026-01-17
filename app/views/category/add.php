<?php include 'app/views/shares/header.php'; ?>

<style>
  body {
    font-family: 'Poppins', sans-serif;
    background: #f8f9fa; /* Nền xám nhạt như danh sách */
  }

  /* Container chính */
  .category-add-container {
    padding-top: 3rem;
    padding-bottom: 3rem;
  }

  /* Tiêu đề trang */
  .page-title {
    color: #ff6200; /* Màu cam chính */
    font-weight: 600;
    text-align: center;
    margin-bottom: 1.5rem;
  }

  /* Card thêm danh mục */
  .category-add-card {
    background: white;
    border-radius: 1rem; /* Bo góc như card sản phẩm */
    padding: 2rem;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); /* Shadow nhẹ */
    border: none;
    transition: transform 0.3s, box-shadow 0.3s;
  }

  .category-add-card:hover {
    transform: translateY(-5px); /* Hiệu ứng hover như danh sách */
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.15);
  }

  /* Label */
  .category-add-card .form-label {
    font-weight: 600;
    color: #333; /* Màu chữ đậm */
  }

  /* Input và textarea */
  .form-control, .form-select {
    border-radius: 0.5rem;
  }

  /* Nút thêm danh mục */
  .btn-add-category {
    background-color: #ff6200; /* Màu cam chính */
    border: none;
    color: white;
    font-weight: bold;
    width: 100%;
    border-radius: 999px; /* Bo tròn như nút trong danh sách */
    padding: 0.75rem;
  }

  .btn-add-category:hover {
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

  /* Thông báo lỗi */
  .alert-danger {
    border-radius: 0.5rem;
    background-color: #f8d7da;
    color: #721c24;
  }
</style>

<div class="container category-add-container">
  <h1 class="page-title">Thêm danh mục mới</h1>

  <?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
      <ul class="mb-0">
        <?php foreach ($errors as $error): ?>
          <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <div class="row justify-content-center">
    <div class="col-md-8">
      <div class="category-add-card">
        <form method="POST" action="/webbanhang/Category/save" class="needs-validation" novalidate>
          <div class="mb-3">
            <label for="name" class="form-label">Tên danh mục:</label>
            <input type="text" id="name" name="name" class="form-control" required>
            <div class="invalid-feedback">Vui lòng nhập tên danh mục.</div>
          </div>

          <div class="mb-3">
            <label for="description" class="form-label">Mô tả:</label>
            <textarea id="description" name="description" class="form-control" rows="3"></textarea>
          </div>

          <button type="submit" class="btn btn-add-category mb-3"><i class="fas fa-plus-circle me-1"></i> Thêm danh mục</button>
        </form>
        <a href="/webbanhang/Category" class="btn btn-back"><i class="fas fa-arrow-left me-1"></i> Quay lại danh sách danh mục</a>
      </div>
    </div>
  </div>
</div>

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