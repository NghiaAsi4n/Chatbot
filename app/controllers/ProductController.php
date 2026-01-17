<?php
require_once('app/config/database.php');
require_once('app/models/ProductModel.php');
require_once('app/models/CategoryModel.php');


class ProductController
{
    private $productModel;
    private $db;


    public function __construct()
    {
        $this->db = (new Database())->getConnection();
        $this->productModel = new ProductModel($this->db);


    }

    public function getDb() {
    return $this->db;
}

private function dfMessages(string $text, int $chunk = 450): array
{
    // 1. Tách toàn bộ câu trả lời thành các dòng (giữ \n)
    $lines = preg_split('/\R/u', trim($text));   // \R = bất kỳ ký tự xuống dòng

    $parts    = [];
    $current  = '';

    foreach ($lines as $ln) {
        // +1 để trừ hao ký tự xuống dòng sẽ thêm
        $needed = mb_strlen($current) + mb_strlen($ln) + 1;

        // Nếu thêm dòng này vượt quá $chunk → đóng gói khối hiện tại
        if ($needed > $chunk && $current !== '') {
            $parts[] = trim($current);
            $current = $ln;           // bắt đầu khối mới
        } else {
            $current .= ($current === '' ? '' : "\n") . $ln;
        }
    }

    // dòng cuối cùng
    if ($current !== '') $parts[] = trim($current);

    // 2. Map thành dạng Dialogflow
    return array_map(
        fn($p) => ['text' => ['text' => [$p]]],
        $parts
    );
}



    private function geminiReply(string $prompt, int $maxTokens = 600): string
{
    // Phần header ép LLM luôn từ chối ngoài scope
    $scope = <<<SCOPE
Bạn CHỈ ĐƯỢC phép trả lời về các chức năng đã triển khai:
- Tra cứu đơn hàng
- Tìm kiếm sản phẩm
- Xem chi tiết sản phẩm
- Hướng dẫn đặt hàng
- Lọc sản phẩm theo giá
- So sánh sản phẩm
- Tra cứu bảo hành
- Khắc phục sự cố thiết bị
- Gợi ý phụ kiện

Nếu câu hỏi nằm ngoài những mục này, hãy trả lời:
"Xin lỗi, em chưa hỗ trợ câu hỏi đó, vui lòng thử lại với các chức năng đã liệt kê."
SCOPE;

    try {
        $g = new GeminiClient();
        return $g->askSmart($scope . "\n\n" . $prompt, $maxTokens, false);
    } catch (\Throwable $e) {
        return 'Xin lỗi, em chưa có thông tin để trả lời 😢';
    }
}

    private function isAdmin()
    {
        return SessionHelper::isAdmin();
    }

    
    public function index()
    {
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $brand = isset($_GET['brand']) ? trim($_GET['brand']) : '';
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $limit = 9; // Số sản phẩm mỗi trang
        $offset = ($page - 1) * $limit;

        // Lấy danh sách sản phẩm và tổng số trang từ ProductModel
        $result = $this->productModel->getProductsWithFilters($search, $brand, $offset, $limit);
        $products = $result['products'];
        $totalProducts = $result['total'];

        // Tính tổng số trang
        $totalPages = ceil($totalProducts / $limit);
        $currentPage = $page;

        $externalProducts = $this->productModel->getExternalProducts();

        include 'app/views/product/list.php';
    }

    public function show($id)
    {
        $product = $this->productModel->getProductById($id);
        if ($product) {
            include 'app/views/product/show.php';
        } else {
            echo "Không thấy sản phẩm.";
        }
    }

    public function add()
    {
        if (!$this->isAdmin()) {
            echo "Bạn không có quyền truy cập chức năng này!";
            exit;
        }
        $categories = (new CategoryModel($this->db))->getCategories();
        include_once 'app/views/product/add.php';
    }

    public function save()
    {
        if (!$this->isAdmin()) {
            echo "Bạn không có quyền truy cập chức năng này!";
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $name        = $_POST['name'] ?? '';
            $brand       = $_POST['brand'] ?? '';
            $description = $_POST['description'] ?? '';
            $price       = $_POST['price'] ?? '';
            $category_id = $_POST['category_id'] ?? null;

            $image = (isset($_FILES['image']) && $_FILES['image']['error'] == 0)
                ? $this->uploadImage($_FILES['image'])
                : "";

            $result = $this->productModel->addProduct($name, $brand, $description, $price, $category_id, $image);

            if (is_array($result)) {
                $errors     = $result;
                $categories = (new CategoryModel($this->db))->getCategories();
                include 'app/views/product/add.php';
            } else {
                header('Location: /webbanhang/Product');
            }
        }
    }

    public function delete($id)
    {
        ini_set('display_errors', 1);
error_reporting(E_ALL);

        if (!$this->isAdmin()) {
            echo "Bạn không có quyền truy cập chức năng này!";
            exit;
        }
        if ($this->productModel->deleteProduct($id)) {
            header('Location: /webbanhang/Product');
        } else {
            echo "Đã xảy ra lỗi khi xóa sản phẩm.";
        }
    }

    public function edit($id)
    {
        if (!$this->isAdmin()) {
            echo "Bạn không có quyền truy cập chức năng này!";
            exit;
        }
        $product    = $this->productModel->getProductById($id);
        $categories = (new CategoryModel($this->db))->getCategories();

        if ($product) {
            include 'app/views/product/edit.php';
        } else {
            echo "Không thấy sản phẩm.";
        }
    }

    public function update()
    {
        if (!$this->isAdmin()) {
            echo "Bạn không có quyền truy cập chức năng này!";
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id          = $_POST['id'];
            $name        = $_POST['name'];
            $brand       = $_POST['brand'];
            $description = $_POST['description'];
            $price       = $_POST['price'];
            $category_id = $_POST['category_id'];

            $image = (isset($_FILES['image']) && $_FILES['image']['error'] == 0)
                ? $this->uploadImage($_FILES['image'])
                : $_POST['existing_image'];

            $edit = $this->productModel->updateProduct($id, $name, $brand, $description, $price, $category_id, $image);
            if ($edit) {
                header('Location: /webbanhang/Product');
            } else {
                echo "Đã xảy ra lỗi khi lưu sản phẩm.";
            }
        }
    }

    private function uploadImage($file)
    {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $target_file    = $target_dir . basename($file["name"]);
        $imageFileType  = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $check          = getimagesize($file["tmp_name"]);

        if ($check === false) {
            throw new Exception("File không phải là hình ảnh.");
        }
        if ($file["size"] > 10 * 1024 * 1024) {
            throw new Exception("Hình ảnh có kích thước quá lớn.");
        }
        if (!in_array($imageFileType, ['jpg', 'jpeg', 'png', 'gif'])) {
            throw new Exception("Chỉ cho phép các định dạng JPG, JPEG, PNG và GIF.");
        }
        if (!move_uploaded_file($file["tmp_name"], $target_file)) {
            throw new Exception("Có lỗi xảy ra khi tải lên hình ảnh.");
        }
        return $target_file;
    }

    public function addToCart($id)
    {
        $product = $this->productModel->getProductById($id);
        if (!$product) {
            echo "Không tìm thấy sản phẩm.";
            return;
        }
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id]['quantity']++;
        } else {
            $_SESSION['cart'][$id] = [
                'name'     => $product->name,
                'price'    => $product->price,
                'quantity' => 1,
                'image'    => $product->image
            ];
        }
        header('Location: /webbanhang/Product/cart');
    }

    public function cart()
    {
        $cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
        include 'app/views/product/cart.php';
    }

    public function removeCartItem()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = $_POST['id'];
            if (isset($_SESSION['cart'][$id])) {
                unset($_SESSION['cart'][$id]);
            }
        }
        header('Location: /webbanhang/Product/cart');
        exit;
    }

    public function updateCart()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id     = $_POST['id'];
            $action = $_POST['action'];
            if (isset($_SESSION['cart'][$id])) {
                if ($action === 'increase') {
                    $_SESSION['cart'][$id]['quantity']++;
                } elseif ($action === 'decrease') {
                    $_SESSION['cart'][$id]['quantity']--;
                    if ($_SESSION['cart'][$id]['quantity'] <= 0) {
                        unset($_SESSION['cart'][$id]);
                    }
                }
            }
        }
        header('Location: /webbanhang/Product/cart');
        exit;
    }

    public function clearCart()
    {
        unset($_SESSION['cart']);
        header('Location: /webbanhang/Product/cart');
        exit;
    }

    public function checkout()
    {
        include 'app/views/product/checkout.php';
    }

    public function processCheckout()
    {
        if (!SessionHelper::isLoggedIn()) {
            echo "Bạn cần đăng nhập trước khi đặt hàng!";
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $name    = $_POST['name'];
            $phone   = $_POST['phone'];
            $address = $_POST['address'];
            if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
                echo "Giỏ hàng trống.";
                return;
            }
            $user_id = SessionHelper::getUserId();
            if (!$user_id) {
                echo "Không tìm thấy thông tin người dùng. Vui lòng đăng nhập lại!";
                return;
            }
            $this->db->beginTransaction();
            try {
                $status = 'đang xử lý';
                $nominatimUrl = "https://nominatim.openstreetmap.org/search?format=json&q=" . urlencode($address);
                $opts         = ["http" => ["method" => "GET", "header" => "User-Agent: MyStoreApp/1.0\r\n"]];
                $context      = stream_context_create($opts);
                $geoResponse  = file_get_contents($nominatimUrl, false, $context);
                $geoData      = json_decode($geoResponse, true);
                if (!$geoData || !isset($geoData[0]['lat'], $geoData[0]['lon'])) {
                    throw new \Exception("Không tìm được tọa độ từ địa chỉ khách hàng.");
                }
                $userLat = $geoData[0]['lat'];
                $userLng = $geoData[0]['lon'];
                $apiKey    = '5b3ce3597851110001cf62481f0f0799a252468ba8de236e4a43e06c';
                $routeUrl  = "https://api.openrouteservice.org/v2/directions/driving-car";
                $postData  = ["coordinates" => [[106.816666, 10.845556], [(float)$userLng, (float)$userLat]]];
                $ch = curl_init($routeUrl);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Content-Type: application/json',
                    "Authorization: $apiKey"
                ]);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
                $routeResponse = curl_exec($ch);
                curl_close($ch);
                $routeData       = json_decode($routeResponse, true);
                $durationSeconds = $routeData['routes'][0]['summary']['duration'];
                $durationHours   = $durationSeconds / 3600;
                $processingHours = 2;
                $totalHours      = $durationHours + $processingHours;
                $rawDays  = $totalHours / 8; 
                $daysNeed = ceil($rawDays);
                if ((int)date('H') >= 16) {
                    $daysNeed++;
                }
                $deliveryDateOnly = $this->addBusinessDays(date('Y-m-d'), $daysNeed);
                $tempTimestamp    = strtotime($deliveryDateOnly . ' 14:00:00');
                $deliveryDateTime = date('Y-m-d H:i:s', $tempTimestamp);
                $status = "Đang giao (dự kiến $deliveryDateTime)";
                $email = $_SESSION['user']['email']; // <-- Lấy email user đang đăng nhập

                $stmt = $this->db->prepare("
    INSERT INTO orders (user_id, name, phone, address, status, delivery_date, email) 
    VALUES (:user_id, :name, :phone, :address, :status, :delivery_date, :email)
");
$stmt->bindParam(':user_id',       $user_id, \PDO::PARAM_INT);
$stmt->bindParam(':name',          $name);
$stmt->bindParam(':phone',         $phone);
$stmt->bindParam(':address',       $address);
$stmt->bindParam(':status',        $status);
$stmt->bindParam(':delivery_date', $deliveryDateTime);
$stmt->bindParam(':email',         $email); // Thêm dòng này
$stmt->execute();

                $order_id = $this->db->lastInsertId();
                $order_code = "DH" . str_pad($order_id, 6, '0', STR_PAD_LEFT);
                $stmt = $this->db->prepare("UPDATE orders SET order_code = :code WHERE id = :id");
                $stmt->bindParam(':code', $order_code);
                $stmt->bindParam(':id',   $order_id);
                $stmt->execute();
                $_SESSION['last_order_code'] = $order_code;
                foreach ($_SESSION['cart'] as $product_id => $item) {
                    $stmt = $this->db->prepare("
                        INSERT INTO order_details (order_id, product_id, quantity, price) 
                        VALUES (:order_id, :product_id, :quantity, :price)
                    ");
                    $stmt->bindParam(':order_id',   $order_id);
                    $stmt->bindParam(':product_id', $product_id);
                    $stmt->bindParam(':quantity',   $item['quantity']);
                    $stmt->bindParam(':price',      $item['price']);
                    $stmt->execute();
                }
                unset($_SESSION['cart']);
                $this->db->commit();
                header('Location: /webbanhang/Product/orderConfirmation');
            } catch (\Exception $e) {
                $this->db->rollBack();
                echo "Lỗi khi xử lý đơn hàng: " . $e->getMessage();
            }
        }
    }

    private function addBusinessDays($startDate, $daysNeeded)
    {
        $date = strtotime($startDate);
        while ($daysNeeded > 0) {
            $date = strtotime("+1 day", $date);
            $dayOfWeek = date('N', $date);
            if ($dayOfWeek < 6) {
                $daysNeeded--;
            }
        }
        return date('Y-m-d', $date);
    }

    public function myOrders()
    {
        if (!SessionHelper::isLoggedIn()) {
            echo "Bạn cần đăng nhập để xem đơn hàng!";
            return;
        }
        $user_id = SessionHelper::getUserId();
        if (!$user_id) {
            echo "Không xác định được user_id. Vui lòng đăng nhập lại.";
            return;
        }
        $stmt = $this->db->prepare("
            SELECT id, order_code, status, delivery_date
            FROM orders 
            WHERE user_id = :uid
              AND status NOT LIKE '%đã giao%' 
            ORDER BY id DESC
        ");
        $stmt->bindParam(':uid', $user_id, \PDO::PARAM_INT);
        $stmt->execute();
        $orders = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        $viewFile = __DIR__ . '/../views/shares/order/myOrders.php';
        include $viewFile;
    }
    
    public function orderConfirmation()
    {
        include 'app/views/product/orderConfirmation.php';
    }

    private function normalizeCategory(string $input): string
{
    $map = [
        'latop' => 'laptop',
        'dien thoai' => 'điện thoại',
        'ti vi' => 'tivi',
        'may tinh bang' => 'máy tính bảng',
    ];
    $input = strtolower(trim($input));
    return $map[$input] ?? $input;
}
private function generateWithRAG(string $question, array $products): string
    {
        $gemini = new GeminiClient();
        $context = "Dưới đây là thông tin các sản phẩm liên quan đến câu hỏi của người dùng:\n";

        foreach ($products as $p) {
            $context .= "- {$p['name']} (" . number_format($p['price'], 0, ',', '.') . "₫): {$p['description']}\n";
        }

        $prompt = <<<PROMPT
Bạn là một trợ lý bán hàng điện tử thân thiện. Trả lời bằng tiếng Việt.
Câu hỏi của người dùng: \"{$question}\"
Dữ liệu sản phẩm có liên quan:
{$context}
Hãy đưa ra câu trả lời phù hợp.
PROMPT;

        return $gemini->ask($prompt, 300);
    }

    public function getAvailableBrands(): array
{
    $stmt = $this->db->query("SELECT DISTINCT brand FROM product WHERE brand IS NOT NULL AND brand != ''");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}
    public function apiGetProductsByBrand(): array
{
    $MAX_SHOW  = 20;
    $req       = json_decode(file_get_contents('php://input'), true);
    $queryText = strtolower($req['queryResult']['queryText'] ?? '');

    // 1. XÁC ĐỊNH BRAND
    $brandRaw = $req['queryResult']['parameters']['eThuongHieu']
             ?? $req['queryResult']['parameters']['ethuonghieu']
             ?? '';
    if (is_array($brandRaw)) $brandRaw = $brandRaw[0];
    $brand = strtolower(trim($brandRaw));

    // fallback dò brand trong câu
    if (!$brand) {
        foreach ($this->getAvailableBrands() as $b) {
            if (strpos($queryText, strtolower($b)) !== false) {
                $brand = strtolower($b);
                break;
            }
        }
    }

    // 2. KIỂM TRA BRAND CÓ TRONG KHO
    $stmt = $this->db->prepare('SELECT 1 FROM product WHERE LOWER(brand)=:b LIMIT 1');
    $stmt->execute([':b' => $brand]);
    if (!$stmt->fetch()) {
        $reply = (new GeminiClient())->askSmart(
            "Bạn là trợ lý bán hàng thân thiện.\n"
          . "Kho không có hãng \"{$brand}\".\n"
          . "Xin lỗi ngắn gọn và gợi ý họ thử hãng khác.",
            400
        );
        return ['fulfillmentMessages' => $this->dfMessages($reply)];
    }

    // 3. XÁC ĐỊNH DANH MỤC
    $catRaw   = $req['queryResult']['parameters']['eDanhMuc']
             ?? $req['queryResult']['parameters']['edanhmuc']
             ?? '';
    if (is_array($catRaw)) $catRaw = $catRaw[0];
    $category = $this->normalizeCategory($catRaw);

    // nếu chưa có từ parameter, thử dò trực tiếp trong câu hỏi
    if (!$category
     && preg_match('/\b(laptop|điện thoại|tivi|máy tính bảng)\b/ui', $queryText, $m)) {
        $category = $this->normalizeCategory($m[1] ?? $m[0]);
    }

    $catId = null;
    if ($category) {
        $cst = $this->db->prepare('SELECT id FROM category WHERE LOWER(name)=:n LIMIT 1');
        $cst->execute([':n' => $category]);
        $row = $cst->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return ['fulfillmentText' => "Danh mục *{$category}* chưa có trong hệ thống 😢"];
        }
        $catId = $row['id'];
    }

    // 4. TRUY VẤN SẢN PHẨM
    $sql = 'SELECT name, price, description
              FROM product
             WHERE LOWER(brand)=:b';
    if ($catId !== null) {
        $sql .= ' AND category_id=:cid';
    }
    $sql .= ' ORDER BY price ASC';

    $pst = $this->db->prepare($sql);
    $pst->bindValue(':b', $brand);
    if ($catId !== null) {
        $pst->bindValue(':cid', $catId, PDO::PARAM_INT);
    }
    $pst->execute();
    $rows = $pst->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        $reply = (new GeminiClient())->askSmart(
            "Bạn là trợ lý bán hàng thân thiện.\n"
          . "Kho không có sản phẩm hãng \"{$brand}\" trong danh mục \"{$category}\".\n"
          . "Xin lỗi ngắn gọn và gợi ý chọn danh mục hoặc hãng khác.",
            400
        );
        return ['fulfillmentMessages' => $this->dfMessages($reply)];
    }

    // 5. GHÉP LIST
    $count   = count($rows);
    $show    = array_slice($rows, 0, $MAX_SHOW);
    $listTxt = "🔎 Danh sách ".($category?"{$category} ":"")."hãng *{$brand}* ({$count} sản phẩm):\n";
    foreach ($show as $r) {
        $listTxt .= "• {$r['name']} — ".number_format($r['price'],0,',','.')." ₫\n";
    }
    if ($count > $MAX_SHOW) {
        $listTxt .= "… và ".($count - $MAX_SHOW)." sản phẩm khác. Bạn muốn xem thêm không?";
    }

    // 6. LỜI DẪN GEMINI (nếu cần)
    $g    = new GeminiClient();
    $lead = $g->askSmart(
        "Bạn là trợ lý bán hàng (tiếng Việt, thân thiện).\n"
      . "Người dùng hỏi: \"{$queryText}\"\n"
      . "Hãy viết 2–3 câu giới thiệu ngắn gọn về "
      . ($category ? "{$category} " : "sản phẩm ")
      . "hãng {$brand}, rồi mời khách xem danh sách chi tiết bên dưới.",
        200
    );

    // 7. KẾT HỢP VÀ TRẢ VỀ
    $answer = trim($lead . "\n\n" . $listTxt);
    $this->logUserMessage($queryText, 'iTimKiemSanPham', false, $answer);
    return ['fulfillmentMessages' => $this->dfMessages($answer)];
}

public function apiGetProductDetail(): array
{
    $req = json_decode(file_get_contents('php://input'), true);

    // 0️⃣ Nhận & chuẩn hoá tham số
    $rawTokens = $req['queryResult']['parameters']['tenSanPham'] ?? '';
    $slotName  = is_array($rawTokens) ? implode(' ', $rawTokens) : trim($rawTokens);

    // fallback về toàn bộ câu nếu slot chưa đủ
    $queryName = $slotName !== ''
               ? $slotName
               : trim($req['queryResult']['queryText'] ?? '');

    // loại bỏ mấy từ đầu định hướng
    $queryName = preg_replace('/^(chi tiết|xem|thông tin)\s+/i', '', $queryName);

    if ($queryName === '') {
        return ['fulfillmentText' => 'Bạn muốn xem chi tiết sản phẩm nào ạ? 🥺'];
    }

    // 1️⃣ Tìm sản phẩm trong CSDL
    $kw  = '%' . mb_strtolower($queryName) . '%';
    $sql = "SELECT p.id, p.name, p.price, p.description, p.brand,p.category_id, c.name AS category
              FROM product p
              JOIN category c ON c.id = p.category_id
             WHERE LOWER(p.name) LIKE :kw
          ORDER BY LENGTH(p.name) ASC
             LIMIT 1";

    $st = $this->db->prepare($sql);
    $st->execute([':kw' => $kw]);
    $p = $st->fetch(PDO::FETCH_ASSOC);
    /* 1.1  Không tìm thấy  → Xin lỗi bằng Gemini ------------------- */
    if (!$p) {
        $g   = new GeminiClient();
        $msg = $g->askSmart(
            "Bạn là trợ lý bán hàng thân thiện (tiếng Việt).\n"
          . "Kho hiện KHÔNG có sản phẩm \"{$queryName}\".\n"
          . "Hãy xin lỗi ngắn gọn và gợi ý khách kiểm tra lại tên hoặc chọn sản phẩm khác.",
            400
        );
        $this->logUserMessage($queryName, 'iProductDetail', false, $msg);
        return ['fulfillmentMessages' => $this->dfMessages($msg)];
    }

    /* 2️⃣ Có sản phẩm  →  Chuẩn bị dữ liệu RAG ---------------------- */
    $min = $p['price'] * 0.8;
    $max = $p['price'] * 1.2;

    $sugSQL = 'SELECT name, price
                 FROM product
                WHERE category_id = :cid
                  AND id <> :id
                  AND price BETWEEN :min AND :max
             ORDER BY price ASC
                LIMIT 4';
    $sugStmt = $this->db->prepare($sugSQL);
    $sugStmt->execute([
    ':cid' => $p['category_id'],
    ':id'  => $p['id'],
    ':min' => $min,
    ':max' => $max
]);
    $rows = $sugStmt->fetchAll(PDO::FETCH_ASSOC);

    /* 2.1 Tạo context cho Gemini ----------------------------------- */
    $ctx  = "THÔNG TIN SẢN PHẨM CHÍNH:\n";
    $ctx .= "• Tên: {$p['name']}\n";
    $ctx .= "• Giá: " . number_format($p['price'], 0, ',', '.') . "₫\n";
    $ctx .= "• Mô tả: {$p['description']}\n";

    $similarBlock = '';
    if ($rows) {
        $similarBlock = "SẢN PHẨM TƯƠNG TỰ (cùng danh mục, giá gần):\n";
        foreach ($rows as $r) {
            $similarBlock .= '• ' . $r['name'] . ' — '
                          . number_format($r['price'], 0, ',', '.') . "₫\n";
        }
    }

    /* 3️⃣ Prompt cho Gemini ---------------------------------------- */
    $prompt = <<<PROMPT
Bạn là trợ lý bán hàng thân thiện (trả lời tiếng Việt).

Người dùng đang quan tâm tới "{$queryName}".

Trước hết, hãy giới thiệu ngắn gọn sản phẩm chính (2–3 câu), nêu 1–2 ưu điểm nổi bật **và mời khách đặt hàng**.

{$ctx}

Sau đó, nếu có, gợi ý tối đa 3 sản phẩm tương tự bên dưới, trình bày dạng gạch đầu dòng "• Tên — Giá".

{$similarBlock}
PROMPT;

    $answer = $this->geminiReply($prompt, 800);
    $this->logUserMessage($queryName, 'iProductDetail', false, $answer);

    /* 4️⃣ Trả về Dialogflow (cắt 450 ký tự/đoạn) ------------------- */
    return ['fulfillmentMessages' => $this->dfMessages($answer)];
}


    public function apiHuongDanDatHang(): array
    {
        $text = <<<TEXT
    🛒 *Hướng dẫn đặt hàng:*
    
    1️⃣ Chọn sản phẩm bạn thích và bấm **"Thêm vào giỏ hàng"**  
    2️⃣ Nhấn nút **"Xem giỏ hàng"** 🛒 ở góc trên  
    3️⃣ Nhấn **"Tiến hành thanh toán"**  
    4️⃣ Nhập thông tin: họ tên, số điện thoại, địa chỉ 📬  
    5️⃣ Nhấn **"Đặt hàng"** để hoàn tất ✅
    
    📦 Đơn hàng sẽ được xử lý và giao từ 1-3 ngày làm việc!  
    ❓ Nếu cần hỗ trợ, đừng ngại hỏi em nhaaaa 💬💕
    TEXT;
        return ['fulfillmentText' => $text];
    }
    
    
    
    public function viewOrder()
    {
        $code = $_GET['code'] ?? '';
        if (!$code) {
            echo "Không tìm thấy đơn hàng!";
            return;
        }
        $stmt = $this->db->prepare("SELECT * FROM orders WHERE order_code = :code");
        $stmt->bindParam(':code', $code);
        $stmt->execute();
        $order = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$order) {
            echo "Không có đơn hàng này nha!";
            return;
        }
        $stmt = $this->db->prepare("
            SELECT p.name, od.quantity, od.price 
            FROM order_details od 
            JOIN product p ON p.id = od.product_id 
            WHERE od.order_id = :id
        ");
        $stmt->bindParam(':id', $order['id']);
        $stmt->execute();
        $items = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        include 'app/views/product/viewOrder.php';
    }

    private function json($data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }
    
    /** So sánh tối đa 4 sản phẩm */
public function apiSoSanhSanPham(): array
{
    $req  = json_decode(file_get_contents('php://input'), true);
    $raw  = $req['queryResult']['parameters']['tensanpham'] ?? '';
    $tokens = is_array($raw) ? $raw : [$raw];
    $names  = array_slice(array_unique(array_map(function($t){
        return is_array($t) ? implode(' ', $t) : trim($t);
    }, $tokens)), 0, 4);

    if (count($names) < 2) {
        return ['fulfillmentText' =>
            'Bạn vui lòng cho mình *tối thiểu 2* sản phẩm để so sánh nha 🥺'
        ];
    }

    // Truy vấn sản phẩm…
    $products = [];
    foreach ($names as $n) {
        $p = $this->findProductByNameExact($n) ?: $this->findProductByNameLike($n);
        if (!$p) {
            $msg = (new GeminiClient())->askSmart(
                "Bạn là trợ lý bán hàng thân thiện (tiếng Việt).\n" .
                "Không tìm thấy sản phẩm \"{$n}\".\n" .
                "Hãy kiểm tra lại tên hoặc chọn sản phẩm khác.",
                350
            );
            $this->logUserMessage($n, 'iCompareNotFound', false, $msg);
            return ['fulfillmentMessages' => $this->dfMessages($msg)];
        }
        $products[] = $p;
    }

    usort($products, fn($a,$b)=> $a['price']<=>$b['price']);
    $rag = "DỮ LIỆU SẢN PHẨM:\n";
    foreach ($products as $p) {
        $rag .= "- {$p['name']} | ".number_format($p['price'],0,',','.')."₫ | ".
                mb_substr($p['description'],0,120)."…\n";
    }

    // Prompt chỉ so sánh giá & hiệu năng chung
    $prompt = <<<PROMPT
Bạn là trợ lý bán hàng điện tử thân thiện, trả lời tiếng Việt.

Người dùng muốn so sánh các sản phẩm sau:
{$rag}

Yêu cầu:
• Trước tiên, liệt kê lại tất cả các sản phẩm trên một cách rõ ràng (dạng gạch đầu dòng với tên và giá).
• Sau đó, viết so sánh ngắn gọn (~3–5 câu).
• Nêu rõ sản phẩm rẻ nhất & mắc nhất, kèm nhận xét chung “giá trị” / “hiệu năng”.
PROMPT;

    $g      = new GeminiClient();
    $answer = $g->askSmart($prompt, 800);
    $joined = implode(', ', $names);
    $this->logUserMessage($joined, 'iSoSanhSanPham', false, $answer);
    return ['fulfillmentMessages' => $this->dfMessages($answer)];
}

    private function findProductByNameExact(string $name): ?array
{
    $stmt = $this->db->prepare(
        'SELECT id, name, price, description 
           FROM product 
          WHERE LOWER(name) = LOWER(:name) LIMIT 1'
    );
    $stmt->execute([':name' => trim(strtolower($name))]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

private function findProductByNameLike(string $name): ?array
{
    $stmt = $this->db->prepare(
        'SELECT id, name, price, description 
           FROM product 
          WHERE name LIKE :kw
          ORDER BY LENGTH(name) ASC
          LIMIT 1'
    );
    $stmt->execute([':kw' => '%'.$name.'%']);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

    private function findProductByName(string $name): ?array
    {
        $stmt = $this->db->prepare("SELECT id, name, price, description FROM product WHERE LOWER(name) = LOWER(:name)");
        $stmt->bindParam(':name', $name, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) return $row;
        $kw = '%' . $name . '%';
        $stmt = $this->db->prepare("SELECT id, name, price, description FROM product WHERE LOWER(name) LIKE :kw ORDER BY CHAR_LENGTH(name) ASC LIMIT 1");
        $stmt->bindParam(':kw', $kw, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

   public function apiGetProductsByPriceRange(): array
{
    $req       = json_decode(file_get_contents('php://input'), true);
    $queryText = strtolower($req['queryResult']['queryText'] ?? '');
if (!preg_match('/\b(giá|từ|đến|triệu|nghìn)\b/', $queryText)) {
        // Chuyển qua fallback hoặc intent khắc phục sự cố
        return $this->apiFallback($req);
    }
    // 1. Đọc slot
    $p         = $req['queryResult']['parameters'] ?? [];
    $category  = strtolower(trim(is_array($p['eDanhMuc'] ?? '') ? $p['eDanhMuc'][0] : ($p['eDanhMuc'] ?? '')));
    $brand     = strtolower(trim(is_array($p['eThuongHieu'] ?? '')? $p['eThuongHieu'][0]: ($p['eThuongHieu'] ?? '')));

    // 2. Fallback dò thương hiệu trong toàn câu nếu slot trống
    if (!$brand) {
        foreach ($this->getAvailableBrands() as $b) {
            if (strpos($queryText, strtolower($b)) !== false) {
                $brand = strtolower($b);
                break;
            }
        }
    }

    // 3. Chuyển giá
    $priceMin = (float)($p['priceMin'] ?? 0);
    $priceMax = (float)($p['priceMax'] ?? 0);
    if ($priceMin > 0 && $priceMin < 1000) $priceMin *= 1_000_000;
    if ($priceMax > 0 && $priceMax < 1000) $priceMax *= 1_000_000;
    if ($priceMin == 0 && $priceMax == 0) $priceMax = 999999999;
    if ($priceMax > 0 && $priceMin > 0 && $priceMax < $priceMin) {
        [$priceMin, $priceMax] = [$priceMax, $priceMin];
    }

    // 4. Lấy category_id nếu có
    $catId = null;
    if ($category) {
        $c = $this->db->prepare('SELECT id FROM category WHERE LOWER(name)=:n LIMIT 1');
        $c->execute([':n' => $category]);
        if ($row = $c->fetch(PDO::FETCH_ASSOC)) {
            $catId = $row['id'];
        } else {
            return ['fulfillmentText' => "Danh mục *{$category}* chưa có trong hệ thống 😢"];
        }
    }

    // 5. Build và chạy truy vấn
    $sql = 'SELECT name, price, description FROM product WHERE price BETWEEN :min AND :max';
    if ($catId)   $sql .= ' AND category_id = :cid';
    if ($brand)   $sql .= ' AND LOWER(brand) = :b';
    $st = $this->db->prepare($sql);
    $st->bindValue(':min', $priceMin);
    $st->bindValue(':max', $priceMax);
    if ($catId)  $st->bindValue(':cid', $catId, PDO::PARAM_INT);
    if ($brand)  $st->bindValue(':b', $brand);
    $st->execute();
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) {
        $reply = $this->geminiReply("Bạn là trợ lý bán hàng; kho không có sp phù hợp. Xin lỗi & gợi ý chỉnh range.");
        return ['fulfillmentMessages' => $this->dfMessages($reply)];
    }

    // 6. Chuẩn bị context + prompt
    $context = "🔎 Danh sách ".($category?"{$category} ":"").($brand?"hãng *{$brand}* ":"")."giá ". 
               ($priceMin>0?((int)($priceMin/1_000_000))."-".((int)($priceMax/1_000_000))." triệu":"dưới ".((int)($priceMax/1_000_000))." triệu").":\n";
    foreach (array_slice($rows, 0, 15) as $r) {
        $context .= "- {$r['name']} — ".number_format($r['price'],0,',','.')."₫\n";
    }

    $prompt = <<<TXT
Bạn là trợ lý bán hàng thân thiện, trả lời tiếng Việt.

{$context}

Gọi hết những sản phẩm trong tầm giá & kêu gọi khách đặt hàng (không nhắc chức năng khác).
TXT;

    $answer = $this->geminiReply($prompt, 700);
    $this->logUserMessage($queryText, 'iFilterPrice', false, $answer);
    return ['fulfillmentMessages' => $this->dfMessages($answer)];
}






    public function logUserMessage(string $message, ?string $intentName = null, bool $isFallback = false, string $response = ''): void
    {
        $userId = SessionHelper::isLoggedIn() ? SessionHelper::getUserId() : null;
        $stmt = $this->db->prepare("
        INSERT INTO chat_log (user_id, message, intent_detected, is_fallback, response) 
        VALUES (:uid, :msg, :intent, :fallback, :response)
    ");
        $stmt->bindParam(':uid', $userId);
        $stmt->bindParam(':msg', $message);
        $stmt->bindParam(':intent', $intentName);
        $stmt->bindParam(':fallback', $isFallback, PDO::PARAM_BOOL);
        $stmt->bindParam(':response', $response);
        $stmt->execute();
    }

    public function viewChatLog()
    {
        if (!SessionHelper::isAdmin()) {
            echo "Bạn không có quyền xem mục này!";
            return;
        }
        $stmt = $this->db->prepare("SELECT * FROM chat_log ORDER BY created_at DESC LIMIT 100");
        $stmt->execute();
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        include 'app/views/admin/chat_log.php';
    }
   public function apiFallback(array $dfRequest): array
{
    $userSay = trim(mb_strtolower($dfRequest['queryResult']['queryText'] ?? ''));

    // 0️⃣ Xử lý lời chào hỏi
    $greetings = ['xin chào', 'chào bạn', 'chào', 'hello', 'hi'];
    foreach ($greetings as $g) {
        if (mb_strpos($userSay, $g) !== false) {
            return ['fulfillmentText' => 'Chào anh/chị 😊 Em có thể giúp gì được ạ?'];
        }
    }

    // 0.1️⃣ Bắt người dùng "muốn mua X" → thông báo cửa hàng chỉ bán điện tử
    if (preg_match('/(?:muốn\s+)?mua\s+(.+)/u', $userSay, $m)) {
        $item = trim($m[1]);
        return ['fulfillmentText' =>
            "Chào anh/chị! Anh/chị muốn mua {$item} ạ? Em xin lỗi nhưng cửa hàng chúng em hiện tại "
          . "chuyên bán thiết bị điện tử, không có bán {$item}. "
          . "Anh/chị có thể tìm mua {$item} ở siêu thị, cửa hàng tạp hóa hoặc các cửa hàng thực phẩm gần đó nhé! "
          . "Em rất tiếc không thể giúp được anh/chị trong việc này. "
          . "Nếu anh/chị cần tư vấn về sản phẩm điện tử nào, em rất sẵn lòng hỗ trợ ạ."
        ];
    }

    // 1️⃣ Nếu user hỏi về camera, pin… (chưa làm chức năng đó) → từ chối
    $unsupported = ['camera', 'pin', 'thời lượng', 'chi tiết camera', 'chi tiết pin'];
    foreach ($unsupported as $kw) {
        if (mb_stripos($userSay, $kw) !== false) {
            return ['fulfillmentText' =>
                'Xin lỗi anh/chị, hiện chatbot chỉ hỗ trợ các chức năng: '.
                'tra cứu đơn, tìm sản phẩm, xem chi tiết, lọc giá, so sánh, bảo hành, '.
                'khắc phục sự cố và gợi ý phụ kiện. Anh/chị vui lòng thử lại theo các mục này nhé!'
            ];
        }
    }

    // 2️⃣ Nếu có match tên sản phẩm trong câu → RAG
    preg_match_all('/[A-Za-z0-9 ]{3,}/u', $userSay, $m);
    $hits = [];
    foreach ($m[0] as $frag) {
        if ($p = $this->findProductByNameLike(trim($frag))) {
            $hits[$p['id']] = $p;
        }
    }
    if ($hits) {
        $answer = $this->generateWithRAG($userSay, array_values($hits));
        $this->logUserMessage($userSay, 'iFallback', true, $answer);
        return ['fulfillmentMessages' => $this->dfMessages($answer)];
    }

    // 3️⃣ Dùng Gemini cho các trường hợp khác với phong cách vui nhộn
    $prompt = <<<PROMPT
Bạn là một trợ lý bán hàng siêu vui tính, trả lời tiếng Việt với phong cách hài hước và thân thiện.
Câu hỏi của người dùng: "{$userSay}"
Nếu câu hỏi không liên quan đến sản phẩm, đơn hàng, hoặc các chức năng như tra cứu sản phẩm, xem chi tiết, lọc giá, so sánh, bảo hành, khắc phục sự cố, hoặc gợi ý phụ kiện, hãy:
- Trả lời một cách vui vẻ,
- Gợi ý nhẹ nhàng quay lại chủ đề mua sắm nếu phù hợp.
Giữ câu trả lời ngắn gọn, khoảng 1-2 câu.
PROMPT;

    $answer = $this->geminiReply($prompt, 400);
    $this->logUserMessage($userSay, 'iFallback', true, $answer);
    return ['fulfillmentMessages' => $this->dfMessages($answer)];
}

public function apiWarranty(): array
{
    $req     = json_decode(file_get_contents('php://input'), true);
    $params  = $req['queryResult']['parameters'];

    $brandRaw = $params['eThuongHieu'] ?? $params['brand'] ?? '';
    $catRaw   = $params['eDanhMuc']   ?? '';

    if (is_array($brandRaw)) $brandRaw = $brandRaw[0];
    if (is_array($catRaw))   $catRaw   = $catRaw[0];

    $brand = strtolower(trim($brandRaw));
    $cat   = strtolower(trim($catRaw));

    if (!$brand && !$cat) {
        return ['fulfillmentText' => 'Bạn vui lòng cho em biết loại thiết bị và thương hiệu nhé 💬'];
    }

    $catId = null;
    if ($cat) {
        $stmt = $this->db->prepare("SELECT id FROM category WHERE LOWER(name)=:c LIMIT 1");
        $stmt->execute([':c' => $cat]);
        $row  = $stmt->fetch(PDO::FETCH_ASSOC);
        $catId = $row['id'] ?? null;
    }

    $policy = $this->productModel->getWarrantyPolicy($catId, $brand);
    if (!$policy) {
        return ['fulfillmentText' => "Hiện em chưa có chính sách bảo hành cho $brand $cat 🙏"];
    }

    $mon  = $policy['warranty_mon'];
    $days = $policy['exchange_day'];
    $note = $policy['note'] ? "\n📌 *Lưu ý:* {$policy['note']}" : '';

    $txt  = "🔧 *Chính sách bảo hành* cho";
    if ($cat)   $txt .= " _{$cat}_";
    if ($brand) $txt .= " hãng *{$brand}*";
    $txt .= ":\n";
    $txt .= "• Thời hạn: *{$mon} tháng*.\n";
    $txt .= "• Đổi mới trong *{$days} ngày* đầu nếu lỗi NSX.$note";

    return ['fulfillmentText' => $txt];
}

/**
 * Hướng dẫn khắc phục sự cố thiết bị
 * yêu cầu param: danhMuc (thiết bị), trieuChung (lỗi)
 */
public function apiTroubleshootDevice(): array
{
    $req  = json_decode(file_get_contents('php://input'), true);
    $para = $req['queryResult']['parameters'] ?? [];

    // 1. Ghép token thành chuỗi đầy đủ
    $deviceTokens  = $para['danhMuc']    ?? '';
    $symptomTokens = $para['trieuChung'] ?? '';

    $device  = is_array($deviceTokens)  ? implode(' ', $deviceTokens)  : $deviceTokens;
    $symptom = is_array($symptomTokens) ? implode(' ', $symptomTokens) : $symptomTokens;

    $device  = trim($device);
    $symptom = trim($symptom);

    if ($device === '' || $symptom === '') {
        return ['fulfillmentText' => 'Bạn cho mình biết thiết bị và lỗi cụ thể nhé 💬'];
    }

    // 2. Lấy bước xử lý trong DB (thử cả dạng thường và viết liền)
    $steps = $this->productModel->getTroubleshootSteps($device, $symptom);
    if (!$steps) {
        $steps = $this->productModel->getTroubleshootSteps(
            mb_strtolower(preg_replace('/\s+/', ' ', $device)),
            mb_strtolower(preg_replace('/\s+/', ' ', $symptom))
        );
    }

    // 3. Nếu không có trong DB → Gemini tự sinh quy trình khắc phục
    if (!$steps) {
        $g = new GeminiClient();

        $fallbackPrompt = <<<TXT
Bạn là một trợ lý kỹ thuật chuyên nghiệp, trả lời bằng tiếng Việt.
Thiết bị: "{$device}"
Triệu chứng: "{$symptom}"
Hãy đưa ra 4–5 bước khắc phục sự cố chi tiết, dễ hiểu, trình bày dạng bullet-list.
TXT;

        $answer = $g->askSmart($fallbackPrompt, 600);

        // Log và trả về
        $this->logUserMessage(
            $req['queryResult']['queryText'] ?? '',
            'iTroubleshootDevice',
            false,
            $answer
        );

        return ['fulfillmentMessages' => $this->dfMessages($answer)];
    }

    // 4. Có bước xử lý → xây context RAG cho Gemini
    $ctx = "BẢNG BƯỚC KHẮC PHỤC:\n";
    foreach ($steps as $idx => $s) {
        $icon = match ($s['severity']) {
            'warning' => '⚠️', 'danger' => '❗', default => '🔧'
        };
        $ctx .= ($idx + 1) . ". {$icon} {$s['instruction_vi']}\n";
    }

    $prompt = <<<PROMPT
Bạn là trợ lý kỹ thuật (trả lời tiếng Việt, thân thiện).

Thiết bị: "{$device}"
Triệu chứng: "{$symptom}"

{$ctx}

Hãy:
• Giới thiệu ngắn gọn (1 câu) khuyên khách thử lần lượt.
• Liệt kê lại các bước ~3–6 dòng, giữ biểu tượng icon như trên.
• Nhắc cuối: "Nếu vẫn không được, vui lòng liên hệ 1800-1234."
PROMPT;

    $g      = new GeminiClient();
    $answer = $g->askSmart($prompt, 600);

    // 5. Ghi log & trả về Dialogflow
    $this->logUserMessage(
        $req['queryResult']['queryText'] ?? '',
        'iTroubleshootDevice',
        false,
        $answer
    );

    return ['fulfillmentMessages' => $this->dfMessages($answer)];
}


public function apiRecommendAccessory(): array
{
    $req = json_decode(file_get_contents('php://input'), true);

    // ⭐ Lấy tên sản phẩm (cover mọi trường hợp key)
    $nameRaw = $req['queryResult']['parameters']['eTenSanPham']
        ?? $req['queryResult']['parameters']['tenSanPham']
        ?? $req['queryResult']['parameters']['etensanpham']
        ?? '';
    if (is_array($nameRaw)) $nameRaw = $nameRaw[0];
    $nameRaw = trim($nameRaw);

    // ⭐ Lấy loại phụ kiện (nếu có)
    $typeRaw = $req['queryResult']['parameters']['eTenPhuKien']
        ?? $req['queryResult']['parameters']['loaiPhuKien']
        ?? $req['queryResult']['parameters']['etype']
        ?? '';
    if (is_array($typeRaw)) $typeRaw = $typeRaw[0];
    $typeRaw = trim($typeRaw);

    if (!$nameRaw) {
        return ['fulfillmentText' => 'Bạn muốn xem phụ kiện cho sản phẩm nào ạ? 😊'];
    }

    // ⭐ Tìm sản phẩm
    $product = $this->productModel->getProductByName($nameRaw);
    if (!$product) {
        return ['fulfillmentText' => "Em chưa tìm thấy sản phẩm *{$nameRaw}* trong kho 😢"];
    }

    // ⭐ Lấy phụ kiện (có thể lấy theo loại nếu có)
    if ($typeRaw) {
        $rows = $this->productModel->getAccessoriesByProductAndType($product['id'], $typeRaw);
    } else {
        $rows = $this->productModel->getAccessoriesByProduct($product['id']);
    }

    if (!$rows) {
        if ($typeRaw) {
            return ['fulfillmentText' => "Hiện chưa có {$typeRaw} cho *{$product['name']}*."];
        } else {
            return ['fulfillmentText' => "Hiện chưa có phụ kiện cho *{$product['name']}*."];
        }
    }

    // ⭐ Xuất kết quả
    $txt = $typeRaw
        ? "🔧 *Danh sách {$typeRaw} cho {$product['name']}*:\n"
        : "🔧 *Phụ kiện cho {$product['name']}*:\n";
    foreach ($rows as $r) {
        $txt .= '• ['.$r['type'].'] '.$r['name'].' — '
            . number_format($r['price'],0,',','.')." ₫\n";
    }
    return ['fulfillmentText' => $txt];
}


public function apiThanks(): array
{
    $replies = [
        "Dạ, em luôn sẵn lòng hỗ trợ ạ 😊",
        "Cảm ơn anh/chị đã tin tưởng em nha 💖",
        "Không có chi đâu ạ, cần gì anh/chị cứ nói 😄",
        "Rất vui khi được giúp đỡ anh/chị 🥰",
        "Cảm ơn lời khen dễ thương của mình nèee 💬💕"
    ];

    $msg = $replies[array_rand($replies)]; 

    $this->logUserMessage(
        'Cảm ơn',
        'iThanks',
        false,
        $msg
    );

    return ['fulfillmentText' => $msg];
}

public function apiAskEmailForOrder(): array
{
    $req       = json_decode(file_get_contents('php://input'), true);
    $orderCode = trim(
        strtoupper(
            $req['queryResult']['parameters']['order_id'] 
            ?? $req['queryResult']['parameters']['order_code'] 
            ?? ''
        )
    );
    $session   = $req['session'] ?? '';

    // Nếu user chưa cho mã order → hỏi lại và đặt context "awaiting_order_id"
    if ($orderCode === '') {
        return [
            'fulfillmentText' => 'Bạn vui lòng cho mình mã đơn (*DHxxxxx*) nha 🧾',
            'outputContexts'  => [
                [
                    'name'          => "{$session}/contexts/awaiting_order_id",
                    'lifespanCount' => 2,
                    'parameters'    => []
                ]
            ]
        ];
    }

    // Ngược lại, đã có orderCode, qua bước hỏi email
    $outputContexts = [[
        'name'          => "{$session}/contexts/awaiting_email_for_order_check",
        'lifespanCount' => 3,
        'parameters'    => ['order_code' => $orderCode]
    ]];

    return [
        'fulfillmentText' => "Mã *{$orderCode}* rồi, bạn vui lòng cho mình email đã dùng để tra đơn nhé 📧",
        'outputContexts'  => $outputContexts
    ];
}





 
public function apiVerifyEmailAndShowOrder(): array
{
    /* 0️⃣  Đọc & kiểm tra input ------------------------------------------------ */
    $req   = json_decode(file_get_contents('php://input'), true);
    $email = trim(($req['queryResult']['parameters']['email'] ?? ''));

    if ($email === '') {
        return ['fulfillmentText' => 'Bạn chưa nhập email rồi ạ 😅'];
    }

    /* 1️⃣  Lấy mã đơn từ context bước 1 ---------------------------------------- */
    $ctxs = $req['queryResult']['outputContexts'] ?? [];
    $code = '';
    foreach ($ctxs as $c) {
        if (str_contains($c['name'], 'awaiting_email_for_order_check')) {
            $code = $c['parameters']['order_code'] ?? '';
            break;
        }
    }
    if ($code === '') {
        return ['fulfillmentText' => 'Mình chưa có mã đơn – bạn vui lòng bắt đầu lại giúp nhé!'];
    }

    /* 2️⃣  Truy vấn DB ---------------------------------------------------------- */
    $stmt = $this->getDb()->prepare(
        "SELECT o.*, od.quantity, od.price, p.name AS prod
           FROM orders o
           LEFT JOIN order_details od ON od.order_id = o.id
           LEFT JOIN product p       ON p.id = od.product_id
          WHERE LOWER(o.order_code)=LOWER(:code)
            AND LOWER(o.email)     =LOWER(:email)"
    );
    $stmt->execute([':code' => $code, ':email' => $email]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    /* 3️⃣  Không tìm thấy  → xin lỗi + giữ context ----------------------------- */
    if (!$rows) {
        $g   = new GeminiClient();
        $msg = $g->askSmart(
            "Bạn là trợ lý CSKH thân thiện, trả lời tiếng Việt. "
          . "Không tìm thấy đơn \"{$code}\" khớp email \"{$email}\". "
          . "Xin lỗi ngắn gọn và hướng dẫn khách kiểm tra lại email "
          . "hoặc liên hệ 1800-1234 nếu cần hỗ trợ thêm.",
            250
        );

        /*  Giữ lại context cho khách thử lại lần cuối  */
        $session = $req['session'] ?? '';
        $ctx     = [[
            'name'          => $session . '/contexts/awaiting_email_for_order_check',
            'lifespanCount' => 1,                 // còn 1 lần nhập nữa
            'parameters'    => ['order_code' => $code]
        ]];

        $this->logUserMessage($req['queryResult']['queryText'] ?? '',
                              'iTrackOrderNotFound', false, $msg);

        return [
            'fulfillmentMessages' => $this->dfMessages($msg),
            'outputContexts'      => $ctx
        ];
    }

    /* 4️⃣  Gom dữ liệu đơn hàng ----------------------------------------------- */
    $o     = $rows[0];
    $items = [];
    foreach ($rows as $r) {
        $items[] = "{$r['prod']} x{$r['quantity']} (" .
                   number_format($r['price'], 0, ',', '.') . "₫)";
    }

    /* 5️⃣  RAG context --------------------------------------------------------- */
    $rag  = "ĐƠN HÀNG {$o['order_code']}:\n";
    $rag .= "- Trạng thái: {$o['status']}\n";
    $rag .= "- Dự kiến giao: {$o['delivery_date']}\n";
    $rag .= "- Sản phẩm:\n  • " . implode("\n  • ", $items);

    /* 6️⃣  Prompt Gemini sinh trả lời ----------------------------------------- */
    $prompt = <<<PROMPT
Bạn là trợ lý CSKH, trả lời tiếng Việt, giọng thân thiện.

Hãy:
1. Xác nhận đã tra cứu thành công đơn {$o['order_code']}.
2. Thông báo trạng thái & ngày giao dự kiến.
3. Liệt kê danh sách sản phẩm (giữ dấu •).
4. Kết thúc bằng câu: "Nếu cần hỗ trợ thêm, bạn cứ hỏi mình nhé!".

{$rag}
PROMPT;

    $g      = new GeminiClient();
    $answer = $g->askSmart($prompt, 800);

    /* 7️⃣  Log & trả về -------------------------------------------------------- */
    $this->logUserMessage($req['queryResult']['queryText'] ?? '',
                          'iTrackOrder', false, $answer);

    return ['fulfillmentMessages' => $this->dfMessages($answer)];
}






 
   



}
