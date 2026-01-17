<?php
require_once('app/config/database.php');
require_once('app/models/CategoryModel.php');
class CategoryController
{
    private $categoryModel;
    private $db;
    public function __construct()
    {
        $this->db = (new Database())->getConnection();
        $this->categoryModel = new CategoryModel($this->db);
    }
    public function list()
    {
        $categories = $this->categoryModel->getCategories();
        include 'app/views/Category/list.php';
    }

    public function show($id)
    {
        $category = $this->categoryModel->getCategoryById($id);
        if ($category) {
            include 'app/views/Category/show.php';
        } else {
            echo "Không thấy danh mục.";
        }
    }
    public function add()
{
    if (!SessionHelper::isAdmin()) {
        echo "Bạn không có quyền truy cập chức năng này!";
        exit;
    }
    
    $categories = (new CategoryModel($this->db))->getCategories();
    include_once 'app/views/Category/add.php';
}

public function save()
{
    if (!SessionHelper::isAdmin()) {
        echo "Bạn không có quyền truy cập chức năng này!";
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $name = $_POST['name'] ?? '';
        $description = $_POST['description'] ?? '';
        $result = $this->categoryModel->addCategory(
            $name,
            $description
        );
        if (is_array($result)) {
            $errors = $result;
            $categories = (new CategoryModel($this->db))->getCategories();
            include 'app/views/category/add.php';
        } else {
            header('Location: /webbanhang/category/list');
        }
    }
}

    public function edit($id)
    {
        $category = $this->categoryModel->getCategoryById($id);
        $categories = (new CategoryModel($this->db))->getCategories();
        if ($category) {
            include 'app/views/category/edit.php';
        } else {
            echo "Không thấy danh mục.";
        }
    }
    public function update()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = $_POST['id'];
            $name = $_POST['name'];
            $description = $_POST['description'];
            $edit = $this->categoryModel->updateCategory(
                $id,
                $name,
                $description
            );
            if ($edit) {
                header('Location: /webbanhang/category/list');
            } else {
                echo "Đã xảy ra lỗi khi lưu danh mục.";
            }
        }
    }
    public function delete($id)
{
    if (!is_numeric($id)) {
        die("ID không hợp lệ.");
    }

    $result = $this->categoryModel->deleteCategory($id);
    if ($result) {
        header('Location: /webbanhang/Category');
        exit();
    } else {
        echo "Lỗi khi xóa danh mục!";
    }
}
    public function index()
{
    $categories = $this->categoryModel->getCategories();
    include 'app/views/category/list.php';
}

}
?>