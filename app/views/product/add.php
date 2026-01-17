<?php include 'app/views/shares/header.php'; ?>

<style>
  body {
    font-family: 'Poppins', sans-serif;
    background: #f8f9fa; /* Nền xám nhạt như danh sách */
  }

  /* Container chính */
  .product-add-container {
    padding-top: 3rem;
    padding-bottom: 3rem;
  }

  /* Card thêm sản phẩm */
  .product-add-card {
    background: white;
    border-radius: 1rem; /* Bo góc như card sản phẩm */
    padding: 2rem;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); /* Shadow nhẹ */
    border: none;
    transition: transform 0.3s, box-shadow 0.3s;
  }

  .product-add-card:hover {
    transform: translateY(-5px); /* Hiệu ứng hover như danh sách */
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.15);
  }

  /* Tiêu đề */
  .product-add-card h1 {
    color: #ff6200; /* Màu cam chính */
    font-weight: 600;
    margin-bottom: 1.5rem;
    text-align: center;
  }

  /* Label */
  .product-add-card label {
    font-weight: 600;
    color: #333; /* Màu chữ đậm */
  }

  /* Input và select */
  .form-control, .form-select {
    border-radius: 0.5rem;
  }

  /* Nút thêm sản phẩm */
  .btn-add-product {
    background-color: #ff6200; /* Màu cam chính */
    border: none;
    color: white;
    font-weight: bold;
    width: 100%;
    border-radius: 999px; /* Bo tròn như nút trong danh sách */
    padding: 0.75rem;
  }

  .btn-add-product:hover {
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

  /* Invalid feedback */
  .invalid-feedback {
    font-size: 0.875rem;
  }
</style>

<div class="container product-add-container">
  <div class="row justify-content-center">
    <div class="col-md-8">
      <div class="product-add-card">
        <h1>Thêm sản phẩm mới</h1>
        <form id="add-product-form" class="needs-validation" novalidate>
          <div class="mb-3">
            <label for="name" class="form-label">Tên sản phẩm:</label>
            <input type="text" id="name" name="name" class="form-control" required>
            <div class="invalid-feedback">Vui lòng nhập tên sản phẩm.</div>
          </div>

          <div class="mb-3">
            <label for="brand" class="form-label">Thương hiệu:</label>
            <input type="text" id="brand" name="brand" class="form-control" value="<?= htmlspecialchars($product['brand'] ?? '') ?>" required>
            <div class="invalid-feedback">Vui lòng nhập thương hiệu.</div>
          </div>

          <div class="mb-3">
            <label for="description" class="form-label">Mô tả:</label>
            <textarea id="description" name="description" class="form-control" required></textarea>
            <div class="invalid-feedback">Vui lòng nhập mô tả.</div>
          </div>

          <div class="mb-3">
            <label for="price" class="form-label">Giá:</label>
            <input type="number" id="price" name="price" class="form-control" step="0.01" required>
            <div class="invalid-feedback">Vui lòng nhập giá.</div>
          </div>

          <div class="mb-4">
            <label for="category_id" class="form-label">Danh mục:</label>
            <select id="category_id" name="category_id" class="form-select" required>
              <option value="">Chọn danh mục</option>
            </select>
            <div class="invalid-feedback">Vui lòng chọn danh mục.</div>
          </div>

          <button type="submit" class="btn btn-add-product mb-3"><i class="fas fa-plus-circle me-1"></i> Thêm sản phẩm</button>
          <a href="/webbanhang/Product/" class="btn btn-back"><i class="fas fa-arrow-left me-1"></i> Quay lại danh sách</a>
        </form>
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

  // Fetch categories
  document.addEventListener("DOMContentLoaded", function () {
    fetch('/webbanhang/api/category')
      .then(response => response.json())
      .then(data => {
        const categorySelect = document.getElementById('category_id');
        data.forEach(category => {
          const option = document.createElement('option');
          option.value = category.id;
          option.textContent = category.name;
          categorySelect.appendChild(option);
        });
      })
      .catch(error => console.error('Lỗi khi tải danh mục:', error));
  });

  // Submit form
  document.getElementById('add-product-form').addEventListener('submit', function (event) {
    event.preventDefault();
    if (!this.checkValidity()) {
      return;
    }
    const formData = new FormData(this);
    const jsonData = {};
    formData.forEach((value, key) => {
      jsonData[key] = value;
    });

    fetch('/webbanhang/api/product/store', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(jsonData)
    })
      .then(response => response.json())
      .then(data => {
        if (data.message === 'Product created successfully') {
          location.href = '/webbanhang/Product';
        } else {
          alert('Thêm sản phẩm thất bại');
        }
      })
      .catch(error => {
        console.error('Lỗi:', error);
        alert('Lỗi khi thêm sản phẩm.');
      });
  });
</script>