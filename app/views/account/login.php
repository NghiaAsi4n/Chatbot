<?php include 'app/views/shares/header.php'; ?>

<style>
  body {
    font-family: 'Poppins', sans-serif;
    background: #f8f9fa; /* Nền xám nhạt như danh sách */
  }

  /* Container chính */
  .login-container {
    padding-top: 3rem;
    padding-bottom: 3rem;
  }

  /* Card đăng nhập */
  .login-card {
    background: white;
    border-radius: 1rem; /* Bo góc như card sản phẩm */
    padding: 2rem;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1); /* Shadow nhẹ */
    border: none;
    transition: transform 0.3s, box-shadow 0.3s;
  }

  .login-card:hover {
    transform: translateY(-5px); /* Hiệu ứng hover như danh sách */
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.15);
  }

  /* Tiêu đề */
  .login-card h2 {
    color: #ff6200; /* Màu cam chính */
    font-weight: 600;
    text-align: center;
    margin-bottom: 1rem;
  }

  /* Văn bản phụ */
  .login-card p {
    color: #6c757d; /* Màu xám như text-muted */
    text-align: center;
  }

  /* Label */
  .login-card .form-label {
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
  .alert-custom {
    background-color: #f8d7da; /* Đỏ nhạt Bootstrap */
    color: #721c24; /* Đỏ đậm */
    border-radius: 0.5rem;
    margin-bottom: 1rem;
  }

  /* Nút đăng nhập */
  .btn-login {
    background-color: #ff6200; /* Màu cam chính */
    border: none;
    color: white;
    font-weight: bold;
    width: 100%;
    border-radius: 999px; /* Bo tròn như nút trong danh sách */
    padding: 0.75rem;
  }

  .btn-login:hover {
    background-color: #e55a00; /* Hover cam đậm */
  }

  /* Link */
  .login-card a {
    color: #ff6200; /* Màu cam chính */
    text-decoration: none;
    font-weight: 600;
  }

  .login-card a:hover {
    color: #e55a00; /* Hover cam đậm */
    text-decoration: underline;
  }
</style>

<section class="login-container">
  <div class="container">
    <div class="row d-flex justify-content-center align-items-center">
      <div class="col-12 col-md-8 col-lg-6 col-xl-5">
        <div class="login-card">
          <div class="card-body text-center">
            <h2 class="fw-bold mb-2 text-uppercase">Đăng nhập</h2>
            <p class="mb-4">Vui lòng nhập tên đăng nhập và mật khẩu!</p>

            <?php if (isset($_SESSION['error'])): ?>
              <div class="alert alert-custom">
                <?php echo htmlspecialchars($_SESSION['error'], ENT_QUOTES, 'UTF-8'); ?>
              </div>
              <?php unset($_SESSION['error']); ?>
            <?php endif; ?>

            <form action="/webbanhang/account/checklogin" method="post" class="needs-validation" novalidate>
              <div class="mb-3">
                <label for="username" class="form-label">Tên đăng nhập</label>
                <input 
                  type="text" 
                  id="username" 
                  name="username" 
                  class="form-control form-control-lg" 
                  placeholder="Tên đăng nhập"
                  required 
                />
                <div class="invalid-feedback">Vui lòng nhập tên đăng nhập.</div>
              </div>

              <div class="mb-3">
                <label for="password" class="form-label">Mật khẩu</label>
                <input 
                  type="password" 
                  id="password" 
                  name="password" 
                  class="form-control form-control-lg"
                  placeholder="Mật khẩu"
                  required 
                />
                <div class="invalid-feedback">Vui lòng nhập mật khẩu.</div>
              </div>

              <button class="btn btn-login btn-lg w-100 mb-3" type="submit">
                <i class="fas fa-sign-in-alt me-1"></i> Đăng nhập
              </button>

              <p class="small mt-3">
                <a href="/webbanhang/account/forgotpassword">Quên mật khẩu?</a>
              </p>

              <p class="mt-4">
                Chưa có tài khoản? 
                <a href="/webbanhang/account/register" class="fw-bold">Đăng ký</a>
              </p>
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