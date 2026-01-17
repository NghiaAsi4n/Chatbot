<?php
require_once 'CRMService.php';

class ProductModel
{
    private $conn;
    private $table_name = "product";
    private string $tblAccessory = 'accessory';
    private string $tblProdAcc   = 'product_accessory';
    private $db; 
    private $crmService;

    public function __construct($db)
    {
        $this->conn = $db;
        $this->db = $db;
        $this->crmService = new CRMService();

    }

    public function getProductsWithFilters($search = '', $brand = '', $offset = 0, $limit = 9)
    {
        // Truy vấn đếm tổng số sản phẩm
        $countSql = "SELECT COUNT(*) FROM product p WHERE 1=1";
        $params = [];
        if ($search) {
            $countSql .= " AND (LOWER(p.name) LIKE :search OR LOWER(p.description) LIKE :search)";
            $params[':search'] = "%" . strtolower($search) . "%";
        }
        if ($brand) {
            $countSql .= " AND LOWER(p.brand) = :brand";
            $params[':brand'] = strtolower($brand);
        }
        $countStmt = $this->db->prepare($countSql);
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        $countStmt->execute();
        $total = $countStmt->fetchColumn();

        // Truy vấn lấy danh sách sản phẩm
        $sql = "SELECT p.*, c.name AS category_name 
                FROM product p 
                LEFT JOIN category c ON p.category_id = c.id 
                WHERE 1=1";
        if ($search) {
            $sql .= " AND (LOWER(p.name) LIKE :search OR LOWER(p.description) LIKE :search)";
        }
        if ($brand) {
            $sql .= " AND LOWER(p.brand) = :brand";
        }
        $sql .= " LIMIT :offset, :limit";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_OBJ);

        return [
            'products' => $products,
            'total' => $total
        ];
    }
    public function getProducts()
{
    $query = "SELECT p.id, p.name, p.description, p.price, p.brand, c.name as category_name
              FROM " . $this->table_name . " p
              LEFT JOIN category c ON p.category_id = c.id";

    $stmt = $this->conn->prepare($query);
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_OBJ);
}


public function getProductById($id)
{
    $query = "SELECT p.id, p.name, p.description, p.price, p.brand, p.category_id, c.name as category_name
              FROM " . $this->table_name . " p
              LEFT JOIN category c ON p.category_id = c.id
              WHERE p.id = :id";

    $stmt = $this->conn->prepare($query);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetch(PDO::FETCH_OBJ);
}
public function getProductByName(string $keyword): ?array
{
    $keyword = trim($keyword);

    /* 1. Cố gắng khớp chính xác (bỏ phân biệt hoa/thường) */
    $sql = "SELECT id,name,category_id,brand
              FROM {$this->table_name}
             WHERE LOWER(name) = :exact
             LIMIT 1";
    $st  = $this->conn->prepare($sql);
    $st->execute([':exact' => mb_strtolower($keyword)]);
    if ($row = $st->fetch(PDO::FETCH_ASSOC)) return $row;

    /* 2. Nếu không có, yêu cầu mọi từ khoá đều phải xuất hiện */
    $tokens = preg_split('/\s+/', mb_strtolower($keyword));
    $conds  = implode(' AND ', array_fill(0, count($tokens), 'LOWER(name) LIKE ?'));
    $sql2   = "SELECT id,name,category_id,brand
                 FROM {$this->table_name}
                WHERE $conds
             ORDER BY CHAR_LENGTH(name) ASC
                LIMIT 1";
    $st2 = $this->conn->prepare($sql2);
    foreach ($tokens as $i => $t) $st2->bindValue($i + 1, "%$t%");
    $st2->execute();
    return $st2->fetch(PDO::FETCH_ASSOC) ?: null;
}

public function getTroubleshootSteps(string $deviceName, string $symptomName): array
{
    $sql = "
        SELECT ts.step_order, ts.instruction_vi, ts.severity
          FROM troubleshoot_step ts
          JOIN symptom         s  ON s.id  = ts.symptom_id
          JOIN device_category dc ON dc.id = s.category_id
         WHERE dc.name_vi = :device        /* so khớp đúng tên thiết bị     */
           AND s.name_vi  = :symptom       /* & đúng tên triệu chứng        */
      ORDER BY ts.step_order
    ";

    $stmt = $this->db->prepare($sql);
    $stmt->execute([
        ':device'  => $deviceName,
        ':symptom' => $symptomName
    ]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}



public function getWarrantyPolicy(?int $catId, string $brand): ?array
{
    $sql = "SELECT warranty_mon, exchange_day, note
              FROM warranty_policies
             WHERE (category_id = :cid OR category_id IS NULL)
               AND (LOWER(brand) = :b OR brand IS NULL)
             ORDER BY -- ưu tiên cụ thể hơn
               (category_id IS NOT NULL) DESC,
               (brand IS NOT NULL)      DESC
             LIMIT 1";
    $stmt = $this->db->prepare($sql);
    $stmt->execute([
        ':cid' => $catId,
        ':b'   => strtolower($brand)
    ]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

public function addProduct($name, $brand, $description, $price, $category_id, $image)
{
    $errors = [];

    if (empty($name)) {
        $errors['name'] = 'Tên sản phẩm không được để trống';
    }
    if (empty($description)) {
        $errors['description'] = 'Mô tả không được để trống';
    }
    if (!is_numeric($price) || $price < 0) {
        $errors['price'] = 'Giá sản phẩm không hợp lệ';
    }
    if (empty($category_id) || !is_numeric($category_id)) {
        $errors['category_id'] = 'Danh mục không hợp lệ';
    }
    if (count($errors) > 0) {
        return $errors;
    }
    
    $query = "INSERT INTO " . $this->table_name . " (name, brand, description, price, category_id, image)
              VALUES (:name, :brand, :description, :price, :category_id, :image)";
    $stmt = $this->conn->prepare($query);

    $name        = htmlspecialchars(strip_tags($name));
    $brand       = htmlspecialchars(strip_tags($brand));
    $description = htmlspecialchars(strip_tags($description));
    $price       = htmlspecialchars(strip_tags($price));
    $category_id = (int) $category_id;
    $image       = htmlspecialchars(strip_tags($image));

    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':brand', $brand);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':price', $price);
    $stmt->bindParam(':category_id', $category_id, \PDO::PARAM_INT);
    $stmt->bindParam(':image', $image);

    if ($stmt->execute()) {
        return true;
    } else {
        $errorInfo = $stmt->errorInfo();
        return ['db_error' => $errorInfo[2] ?? 'Không rõ lỗi'];
    }
}


    public function updateProduct($id, $name, $brand, $description, $price, $category_id, $image)
{
    $query = "UPDATE " . $this->table_name . " 
              SET name = :name, brand = :brand, description = :description, price = :price, category_id = :category_id, image = :image 
              WHERE id = :id";

    $stmt = $this->conn->prepare($query);

    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->bindParam(':name', $name);
    $stmt->bindParam(':brand', $brand);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':price', $price);
    $stmt->bindParam(':category_id', $category_id, PDO::PARAM_INT);
    $stmt->bindParam(':image', $image);

    return $stmt->execute();
}


public function deleteProduct($id)
{
    try {
        $this->conn->beginTransaction();

        // 1) Xóa phụ kiện liên quan
        $sql1 = "DELETE FROM accessory_product WHERE product_id = :id";
        $stmt1 = $this->conn->prepare($sql1);
        $stmt1->execute([':id' => $id]);

        // 2) Xóa product
        $sql2 = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt2 = $this->conn->prepare($sql2);
        $stmt2->execute([':id' => $id]);

        $this->conn->commit();
        return true;
    } catch (\Exception $e) {
        $this->conn->rollBack();
        // Bạn có thể log lỗi $e->getMessage() ở đây
        return false;
    }
}

    public function getExternalProducts()
    {
        $url = "https://fakestoreapi.com/products/category/electronics";
        $json = file_get_contents($url); // Gọi API
        return json_decode($json, true); // Trả về mảng dữ liệu
    }
    public function getAccessories(int $productId): array
{
    $stmt = $this->db->prepare("
        SELECT a.id, a.name, a.price AS default_price, a.brand, a.image, 'Phụ kiện' AS type
          FROM product_accessory pa
          JOIN accessories a ON a.id = pa.accessory_id
         WHERE pa.product_id = :pid
    ");
    $stmt->execute([':pid' => $productId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
public function getAccessoriesByProduct($productId) {
    $sql = "SELECT a.* 
            FROM accessories a
            JOIN accessory_product ap ON a.id = ap.accessory_id
            WHERE ap.product_id = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$productId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

public function getAccessoriesByProductAndType($productId, $type) {
    $sql = "SELECT a.*
            FROM accessories a
            JOIN accessory_product ap ON a.id = ap.accessory_id
            WHERE ap.product_id = ? AND a.type = ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute([$productId, $type]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
public function getProductIdByName($productName) {
    $sql = "SELECT id FROM products WHERE name LIKE ?";
    $stmt = $this->conn->prepare($sql);
    $stmt->execute(['%' . $productName . '%']);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['id'] : null;
}

      

      
}
