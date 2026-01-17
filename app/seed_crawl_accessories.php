<?php
/**
 * Crawl phụ kiện thật từ Shopee & liên kết với từng sản phẩm.
 * Chạy:  php app/seed_crawl_accessories.php
 * Yêu cầu: app/config/database.php trả về PDO $pdo
 */

$pdo = require __DIR__ . '/config/database.php';

const SHOPEE_URL = 'https://shopee.vn/api/v4/search/search_items';
const CURL_UA    = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 '
                 . '(KHTML, like Gecko) Chrome/122.0 Safari/537.36';

/* ---------- 0. Hàm rút gọn model ---------- */
function normalizeModel(string $raw): string
{
    // cắt mọi thứ sau dấu |  (iPhone … | Chính hãng VN/A)
    $base = explode('|', $raw)[0];
    // bỏ dung lượng GB/TB
    $base = preg_replace('/\s+\d+\s?(GB|TB)\b/i', '', $base);
    // bỏ chuỗi “Chính hãng …”
    $base = preg_replace('/Chính hãng.*$/i', '', $base);
    return trim($base);
}

/* -------- 1. Loại phụ kiện cần crawl -------- */
$ACCESS_RULES = [
    'Ốp lưng'        => 'Case',
    'Kính cường lực' => 'Cường lực',
    'Sạc nhanh'      => 'Sạc',
    'Cáp sạc'        => 'Cáp',
    'Tai nghe'       => 'Tai nghe',
];

/* -------- 2. Helper: gọi Shopee -------- */
function fetchShopee(string $keyword, int $limit = 5): array
{
    $params = [
        'by'        => 'relevancy',
        'keyword'   => $keyword,
        'limit'     => $limit,
        'newest'    => 0,
        'order'     => 'desc',
        'page_type' => 'search',
        'scenario'  => 'PAGE_GLOBAL_SEARCH',
        'version'   => 2,
        'merge'     => 1,
    ];
    $url = SHOPEE_URL . '?' . http_build_query($params);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_USERAGENT      => CURL_UA,
        CURLOPT_REFERER        => 'https://shopee.vn',
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $raw = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http !== 200 || !$raw) {
        echo "⚠  Shopee HTTP $http for \"$keyword\"\n";
        return [];
    }

    $json = json_decode($raw, true);
    return $json['items'] ?? [];
}

/* -------- 3. Helper DB -------- */
function ensureType(PDO $pdo, string $name): int
{
    $sel = $pdo->prepare('SELECT id FROM accessory_type WHERE name = ?');
    $sel->execute([$name]);
    if ($id = $sel->fetchColumn()) {
        return (int) $id;
    }
    $pdo->prepare('INSERT INTO accessory_type(name) VALUES (?)')->execute([$name]);
    return (int) $pdo->lastInsertId();
}

function ensureAccessory(PDO $pdo, int $typeId, string $name, int $price, string $img = ''): int
{
    $sel = $pdo->prepare('SELECT id FROM accessory WHERE name = ?');
    $sel->execute([$name]);
    if ($id = $sel->fetchColumn()) {
        return (int) $id;
    }
    $in = $pdo->prepare(
        'INSERT INTO accessory(type_id,name,default_price,image)
         VALUES (?,?,?,?)'
    );
    $in->execute([$typeId, $name, $price, $img]);
    return (int) $pdo->lastInsertId();
}

/* -------- 4. Main loop -------- */
$link = $pdo->prepare(
    'INSERT IGNORE INTO product_accessory(product_id, accessory_id) VALUES (?, ?)'
);

$prodQ = $pdo->query('SELECT id, name FROM product');
$totalLink = 0;

foreach ($prodQ as $p) {
    $modelFull  = $p['name'];
    $modelClean = normalizeModel($modelFull);

    foreach ($ACCESS_RULES as $typeName => $kw) {
        $searchKey = "$typeName $modelClean";
        $items     = fetchShopee($searchKey, 5);

        if (!$items) continue;

        $typeId = ensureType($pdo, $typeName);

        foreach ($items as $it) {
            $ib    = $it['item_basic'] ?? null;
            if (!$ib) continue;

            $aName = $ib['name'];
            $price = (int) round($ib['price_min'] / 100); // Shopee price unit = 100đ
            $img   = 'https://cf.shopee.vn/file/' . $ib['image'];

            $aid = ensureAccessory($pdo, $typeId, $aName, $price, $img);
            if ($link->execute([$p['id'], $aid])) $totalLink++;
        }
        usleep(500_000); // 0,5s để tránh rate-limit
    }
    echo "✔  {$modelFull}\n";
}

echo "✅  Hoàn tất crawl phụ kiện. Đã tạo {$totalLink} liên kết.\n";
