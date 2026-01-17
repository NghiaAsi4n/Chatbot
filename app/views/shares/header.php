<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quản lý sản phẩm</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
  <style>
    body {
      font-family: 'Poppins', sans-serif;
      background: #f8f9fa;
    }
    .navbar-gradient {
      background: linear-gradient(to right, #ff6200, #fd9e40);
    }
    .navbar-brand,
    .navbar-nav .nav-link {
      color: #ffffff !important;
      font-weight: 600;
      text-shadow: 0 1px 1px rgba(0,0,0,0.3);
      transition: color 0.3s;
    }
    .navbar-brand:hover,
    .navbar-nav .nav-link:hover {
      color: #e0e0e0 !important;
    }
    .navbar {
      padding: 0.8rem 1rem;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    .btn-logout {
      background-color: #e55a00;
      color: white;
      border-radius: 999px;
      font-weight: bold;
      padding: 0.5rem 1rem;
    }
    .btn-logout:hover {
      background-color: #d04f00;
    }
    .user-info {
      color: #ffffff !important;
      font-weight: 500;
      padding: 0.5rem 1rem;
    }
  </style>
</head>
<body>
  <nav class="navbar navbar-expand-lg navbar-dark navbar-gradient">
    <div class="container">
      <a class="navbar-brand" href="/webbanhang/Product">Quản lý sản phẩm</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
              aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto">
          <li class="nav-item">
            <a class="nav-link" href="/webbanhang/Product/">Danh sách sản phẩm</a>
          </li>
          <?php if (SessionHelper::isAdmin()): ?>
            <li class="nav-item">
              <a class="nav-link" href="/webbanhang/Product/add">Thêm sản phẩm</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="/webbanhang/Product/viewChatLog">Lịch sử chat</a>
            </li>
          <?php endif; ?>
          <li class="nav-item">
            <?php if (SessionHelper::isLoggedIn()): ?>
              <span class="user-info">
                <?= htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8') ?>
                (<?= SessionHelper::getRole() ?>)
              </span>
            <?php else: ?>
              <a class="nav-link" href="/webbanhang/account/login">Đăng nhập</a>
            <?php endif; ?>
          </li>
          <?php if (SessionHelper::isLoggedIn()): ?>
            <li class="nav-item">
              <a class="nav-link btn-logout" href="/webbanhang/account/logout">Đăng xuất</a>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>

  <div class="container mt-4">