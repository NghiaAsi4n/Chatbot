<?php include 'app/views/shares/header.php'; ?>

<div class="container mt-5">
    <h1 class="text-center mb-4">Danh sách danh mục</h1>

    <div class="text-center mb-4">
        <a href="/webbanhang/Category/add" class="btn btn-success btn-lg">➕ Thêm danh mục mới</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <ul class="list-group">
                <?php foreach ($categories as $category): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="text-primary fw-bold">
                                📂 <?php echo htmlspecialchars($category->name, ENT_QUOTES, 'UTF-8'); ?>
                            </h5>
                            <p class="text-muted">
                                <?php echo nl2br(htmlspecialchars($category->description, ENT_QUOTES, 'UTF-8')); ?>
                            </p>
                        </div>
                        <a href="/webbanhang/Category/delete/<?php echo $category->id; ?>" 
                           class="btn btn-danger btn-sm px-3 py-2 fw-bold"
                           onclick="return confirm('Bạn có chắc chắn muốn xóa danh mục này?');">
                           ❌ Xóa
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>

<?php include 'app/views/shares/footer.php'; ?>
