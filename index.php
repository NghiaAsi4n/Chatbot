<?php
// .env loader
if (file_exists('.env')) {
    $lines = file('.env');
    foreach ($lines as $line) {
        if (trim($line) === '' || str_starts_with(trim($line), '#')) continue;
        putenv(trim($line));
    }
}

session_start();
ini_set('display_errors', 0);


require_once 'app/models/ProductModel.php';
require_once 'app/helpers/SessionHelper.php';
require_once 'app/libs/GeminiClient.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = file_get_contents('php://input');
    $req   = json_decode($input, true);

    if (isset($req['queryResult'])) {
        require_once 'app/controllers/ProductController.php';
        $controller = new ProductController();

        $message    = $req['queryResult']['queryText']            ?? '[Chưa xác định]';
        $intent     = $req['queryResult']['intent']['displayName']?? 'Không rõ';
        $isFallback = ($intent === 'iFallback');
        $params     = $req['queryResult']['parameters'] ?? [];

        $response = [
            'fulfillmentText' => 'Em chưa hiểu câu này mình nói đó 😅, mình thử hỏi cách khác được không ạ?'
        ];

        try {
            switch ($intent) {
                case 'iTraCuuDonHangTheoMa':
                    $response = $controller->apiAskEmailForOrder();
                    break;
                case 'iXacMinhEmailChoTraCuuDonHang':
                    $response = $controller->apiVerifyEmailAndShowOrder();
                    break;
                case 'iTimKiemSanPham':
                    $response = $controller->apiGetProductsByBrand();
                    break;
                case 'iXemChiTietSanPham':
                    $response = $controller->apiGetProductDetail();
                    break;
                case 'iHuongDanDatHang':
                    $response = $controller->apiHuongDanDatHang();
                    break;
                case 'iLocSanPhamTheoGia':
                    $response = $controller->apiGetProductsByPriceRange();
                    break;
                case 'iSoSanhSanPham':
                    $response = $controller->apiSoSanhSanPham();
                    break;
                case 'iBaoHanh':
                    $response = $controller->apiWarranty();
                    break;
                case 'iTroubleshootDevice':
                    $response = $controller->apiTroubleshootDevice();
                    break;
                case 'iFallback':
                    $response = $controller->apiFallback($req);
                    break;
                case 'iGoiYPhuKien':
                    $response = $controller->apiRecommendAccessory();
                    break;
                case 'iThanks':
                    $response = $controller->apiThanks();
                    break;
            }
        } catch (Exception $e) {
            $response = ['fulfillmentText' => 'Lỗi hệ thống: ' . $e->getMessage()];
        }

        if ($intent !== 'iFallback') {
            $controller->logUserMessage(
                $message,
                $intent,
                $isFallback,
                $response['fulfillmentText'] ?? ''
            );
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// --- Router không đổi ---
$url = $_GET['url'] ?? '';
$url = rtrim($url, '/');
$url = filter_var($url, FILTER_SANITIZE_URL);
$urlParts = explode('/', $url);

if (!empty($urlParts[0]) && strtolower($urlParts[0]) === 'api') {
    $resource        = $urlParts[1] ?? 'product';
    $controllerName  = ucfirst($resource) . 'ApiController';
    $controllerFile  = "app/controllers/$controllerName.php";
    $action          = $urlParts[2] ?? 'index';
    $params          = array_slice($urlParts, 3);

    if (!file_exists($controllerFile))   die('❌ API Controller not found');
    require_once $controllerFile;

    $controller = new $controllerName();
    if (!method_exists($controller, $action)) die('❌ Action not found');

    call_user_func_array([$controller, $action], $params);
    exit;
}

$controllerName = ($urlParts[0] ?? '') !== ''
    ? ucfirst($urlParts[0]) . 'Controller'
    : 'ProductController';

$action = $urlParts[1] ?? 'index';
$params = array_slice($urlParts, 2);

$controllerFile = "app/controllers/$controllerName.php";
if (!file_exists($controllerFile)) die('❌ Controller not found');
require_once $controllerFile;

$controllerInstance = new $controllerName();

if ($controllerName === 'ProductController' && $action === 'chatLog') {
    $controllerInstance->viewChatLog();
    exit;
}

if (!method_exists($controllerInstance, $action)) die('❌ Action not found');
call_user_func_array([$controllerInstance, $action], $params);

