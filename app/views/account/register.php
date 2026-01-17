<?php include 'app/views/shares/header.php'; ?>

<style>
  body {
    font-family: 'Poppins', sans-serif;
    background: #f8f9fa; /* Nền xám nhạt như danh sách */
  }

  /* Container chính */
  .register-container {
    padding-top: 3rem;
    padding-bottom: 3rem;
  }

  /* Card đăng ký */
  .register-card {
    background: white;
    border-radius: 1rem; /* Bo góc như card sản phẩm */
    padding: 2rem;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); /* Shadow nhẹ */
    border: none;
    transition: transform 0.3s, box-shadow 0.3s;
  }

  .register-card:hover {
    transform: translateY(-5px); /* Hiệu ứng hover như danh sách */
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.15);
  }

  /* Tiêu đề */
  .register-card h2 {
    color: #ff6200; /* Màu cam chính */
    font-weight: 600;
    text-align: center;
    margin-bottom: 1.5rem;
  }

  /* Label */
  .register-card .form-label {
    font-weight: 600;
    color: #333; /* Màu chữ đậm */
  }

  /* Input */
  .form-control {
    border-radius: 0.5rem;
    font-size: 1rem;
  }

  /* Placeholder */
  ::placeholder {
    color: #bbb;
  }

  /* Thông báo lỗi */
  .alert-danger {
    background-color: #f8d7da; /* Đỏ nhạt Bootstrap */
    color: #721c24; /* Đỏ đậm */
    border-radius: 0.5rem;
    margin-bottom: 1rem;
  }

  /* Nút đăng ký */
  .btn-register {
    background-color: #ff6200; /* Màu cam chính */
    border: none;
    color: white;
    font-weight: bold;
    width: 100%;
    border-radius: 999px; /* Bo tròn như nút trong danh sách */
    padding: 0.75rem;
  }

  .btn-register:hover {
    background-color: #e55a00; /* Hover cam đậm */
  }
</style>

<section class="register-container">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-12 col-md-8 col-lg-6">
        <div class="register-card">
          <div class="card-body">
            <h2 class="text-center mb-4">Đăng ký</h2>

            <?php if (isset($errors) && !empty($errors)): ?>
              <div class="alert alert-danger">
                <ul class="mb-0">
                  <?php foreach ($errors as $err): ?>
                    <li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>

            <form action="/webbanhang/account/save" method="post" class="needs-validation" novalidate>
              <div class="row mb-3">
                <div class="col-sm-6 mb-3 mb-sm-0">
                  <label for="username" class="form-label">Tên đăng nhập</label>
                  <input 
                    type="text" 
                    class="form-control" 
                    id="username" 
                    name="username" 
                    placeholder="Nhập tên đăng nhập"
                    required
                  >
                  <div class="invalid-feedback">Vui lòng nhập tên đăng nhập.</div>
                </div>
                <div class="col-sm-6">
                  <label for="fullname" class="form-label">Họ và tên</label>
                  <input 
                    type="text" 
                    class="form-control" 
                    id="fullname" 
                    name="fullname" 
                    placeholder="Nhập họ và tên"
                    required
                  >
                  <div class="invalid-feedback">Vui lòng nhập họ và tên.</div>
                </div>
              </div>

              <div class="row mb-3">
                <div class="col-sm-6 mb-3 mb-sm-0">
                  <label for="email" class="form-label">Email</label>
                  <input 
                    type="email" 
                    class="form-control" 
                    id="email" 
                    name="email" 
                    placeholder="Nhập email"
                    required
                  >
                  <div class="invalid-feedback">Vui lòng nhập email hợp lệ.</div>
                </div>
                <div class="col-sm-6">
                  <label for="phone" class="form-label">Số điện thoại</label>
                  <input 
                    type="text" 
                    class="form-control" 
                    id="phone" 
                    name="phone" 
                    placeholder="Nhập số điện thoại (tùy chọn)"
                  >
                </div>
              </div>

              <div class="row mb-3">
                <div class="col-sm-6 mb-3 mb-sm-0">
                  <label for="password" class="form-label">Mật khẩu</label>
                  <input 
                    type="password" 
                    class="form-control" 
                    id="password" 
                    name="password" 
                    placeholder="Nhập mật khẩu"
                    required
                  >
                  <div class="invalid-feedback">Vui lòng nhập mật khẩu.</div>
                </div>
                <div class="col-sm-6">
                  <label for="confirmpassword" class="form-label">Xác nhận mật khẩu</label>
                  <input 
                    type="password" 
                    class="form-control" 
                    id="confirmpassword" 
                    name="confirmpassword" 
                    placeholder="Nhập lại mật khẩu"
                    required
                  >
                  <div class="invalid-feedback">Vui lòng nhập lại mật khẩu.</div>
                </div>
              </div>

              <div class="text-center">
                <button class="btn btn-register px-5 fw-bold" type="submit">
                  <i class="fas fa-user-plus me-1"></i> Đăng ký
                </button>
              </div>
            </form>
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