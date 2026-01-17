<?php

require_once('app/config/database.php');
require_once('app/models/ProductModel.php');
require_once('app/models/CategoryModel.php');

class ProductApiController
{
    private $productModel;
    private $db;

    public function __construct()
    {
        $this->db = (new Database())->getConnection();
        $this->productModel = new ProductModel($this->db);
    }

    public function index()
    {
        header('Content-Type: application/json');
        echo json_encode($this->productModel->getProducts());
    }

    public function show($id)
    {
        header('Content-Type: application/json');
        $product = $this->productModel->getProductById($id);
        if ($product) {
            echo json_encode($product);
        } else {
            http_response_code(404);
            echo json_encode(['message' => 'Product not found']);
        }
    }

    public function store() {
        $data = json_decode(file_get_contents('php://input'), true);
        $name = $data['name'] ?? '';
        $brand = $data['brand'] ?? '';
        $description = $data['description'] ?? '';
        $price = $data['price'] ?? '';
        $category_id = $data['category_id'] ?? null;
        $image = $data['image'] ?? '';

        $result = $this->productModel->addProduct($name, $brand, $description, $price, $category_id, $image);
        if ($result === true) {
            echo json_encode(['message' => 'Product created successfully']);
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'Thêm thất bại 😢', 'errors' => $result, 'debug' => $data]);
        }
    }

    public function update()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id          = $_POST['id'] ?? '';
            $name        = $_POST['name'] ?? '';
            $brand       = $_POST['brand'] ?? '';
            $description = $_POST['description'] ?? '';
            $price       = $_POST['price'] ?? '';
            $category_id = $_POST['category_id'] ?? '';
            $image       = $_POST['image'] ?? '';

            $edit = $this->productModel->updateProduct($id, $name, $brand, $description, $price, $category_id, $image);

            header('Content-Type: application/json');
            if ($edit) {
                echo json_encode(['message' => 'Cập nhật thành công']);
            } else {
                echo json_encode(['message' => 'Cập nhật thất bại']);
            }
        }
    }

    public function destroy($id)
    {
        header('Content-Type: application/json');
        if ($this->productModel->deleteProduct($id)) {
            echo json_encode(['message' => 'Product deleted successfully']);
        } else {
            http_response_code(400);
            echo json_encode(['message' => 'Product deletion failed']);
        }
    }

    public function getProductsByBrand()
    {
        header('Content-Type: application/json');
        $req = json_decode(file_get_contents('php://input'), true);
        $brand = $req['queryResult']['parameters']['ethuonghieu'] ?? '';
        if (is_array($brand)) {
            $brand = $brand[0];
        }
        $brand = strtolower($brand);

        if (!$brand) {
            echo json_encode(['fulfillmentText' => 'Bạn muốn tìm sản phẩm của hãng nào vậy ạ? 💬']);
            return;
        }

        $sql  = 'SELECT name, price FROM product WHERE LOWER(name) LIKE :keyword';
        $stmt = $this->db->prepare($sql);
        $keyword = "%{$brand}%";
        $stmt->bindParam(':keyword', $keyword, PDO::PARAM_STR);
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($products)) {
            echo json_encode(['fulfillmentText' => "Hiện tại không có sản phẩm nào của hãng {$brand} nha 🥺."]);
            return;
        }

        $text = "🛍️ Đây là các sản phẩm của hãng *{$brand}*:\n";
        foreach ($products as $p) {
            $text .= '- ' . $p['name'] . ' (Giá: ' . number_format($p['price'], 0, ',', '.') . " VND)\n";
        }
        echo json_encode(['fulfillmentText' => $text]);
    }
}
