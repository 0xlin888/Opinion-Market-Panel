<?php
/**
 * PHP Proxy for Opinion.trade Market Depth API
 * 功能：转发深度数据请求，完全透传参数，使用随机代理
 * Path: /opinion/api/trending/depth.php
 */

// 1. 基础 CORS 设置
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

// 处理预检请求
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// ---------------------------------------------------------
// 第一步：获取代理配置 (从上级目录 proxy.txt)
// ---------------------------------------------------------

$proxyFile = dirname(__DIR__) . '/proxy.txt'; // 获取上级目录文件
$selectedProxy = null;
$proxyAuth = null;

if (file_exists($proxyFile)) {
    $proxies = file($proxyFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    if (!empty($proxies)) {
        // 随机选择一行
        $randomLine = trim($proxies[array_rand($proxies)]);
        
        // 解析 IP:Port:User:Pass
        $parts = explode(':', $randomLine);
        
        if (count($parts) >= 2) {
            $selectedProxy = $parts[0] . ':' . $parts[1]; // IP:Port
            if (count($parts) >= 4) {
                $proxyAuth = $parts[2] . ':' . $parts[3]; // User:Pass
            }
        }
    }
} else {
    // 找不到代理文件，返回 500
    http_response_code(500);
    echo json_encode(['code' => 500, 'msg' => 'Proxy config not found']);
    exit;
}

if (!$selectedProxy) {
    http_response_code(500);
    echo json_encode(['code' => 500, 'msg' => 'No valid proxy available']);
    exit;
}

// ---------------------------------------------------------
// 第二步：构建目标 URL (透传参数)
// ---------------------------------------------------------

$baseUrl = "https://proxy.opinion.trade:8443/api/bsc/api/v2/order/market/depth";

// 直接获取前端传来的所有参数，不做任何修改或预设
$queryString = http_build_query($_GET);

// 拼接完整 URL
$targetUrl = $baseUrl;
if (!empty($queryString)) {
    $targetUrl .= '?' . $queryString;
}

// ---------------------------------------------------------
// 第三步：cURL 请求
// ---------------------------------------------------------

$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, $targetUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15); // 深度数据通常较小，15秒足矣

// 端口设置 (目标是 8443)
curl_setopt($ch, CURLOPT_PORT, 8443);

// SSL 忽略
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

// 伪装 UA
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');

// 代理设置
curl_setopt($ch, CURLOPT_PROXY, $selectedProxy);
if ($proxyAuth) {
    curl_setopt($ch, CURLOPT_PROXYUSERPWD, $proxyAuth);
}

// 执行
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);

curl_close($ch);

// ---------------------------------------------------------
// 第四步：输出
// ---------------------------------------------------------

if ($response === false) {
    http_response_code(502);
    echo json_encode([
        'code' => 502,
        'msg' => 'Proxy Request Failed',
        'error' => $curlError,
        'url' => $targetUrl // 调试用，生产环境可移除
    ]);
} else {
    http_response_code($httpCode);
    echo $response;
}
?>