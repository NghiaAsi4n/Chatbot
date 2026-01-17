<?php
require_once('app/config/database.php');
require_once('app/models/CategoryModel.php');

class CategoryApiController
{
    private $categoryModel;
    private $db;
    public function __construct()
    {
        $this->db = (new Database())->getConnection();
        $this->categoryModel = new CategoryModel($this->db);
    }
    public function index()
    {
        header('Content-Type: application/json');
        $categories = $this->categoryModel->getCategories();
        echo json_encode($categories);
    }

    public function store()
    {
        $data = json_decode(file_get_contents("php://input"), true);
        
        if (!isset($data['name']) || !isset($data['description'])) {
            echo json_encode(["message" => "Thiếu dữ liệu"]);
            return;
        }

        $result = $this->categoryModel->addCategory($data['name'], $data['description']);
        echo json_encode(["success" => $result]);
    }

    public function update($id)
    {
        $data = json_decode(file_get_contents("php://input"), true);

        if (!isset($data['name']) || !isset($data['description'])) {
            echo json_encode(["message" => "Thiếu dữ liệu"]);
            return;
        }
        $result = $this->categoryModel->updateCategory($id, $data['name'], $data['description']);
        echo json_encode(["success" => $result]);
    }

    public function destroy($id)
    {
        $result = $this->categoryModel->deleteCategory($id);
        echo json_encode(["success" => $result]);
    }
}