<?php
/**
 * PHP Proxy for Opinion.trade
 * 目录结构适配版
 * Current File: /opinion/api/trending/index.php
 * Proxy File:   /opinion/api/proxy.txt
 */

// 1. 允许跨域 (CORS)
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

// 处理预检请求
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// ---------------------------------------------------------
// 第一步：读取上一级目录的 proxy.txt
// ---------------------------------------------------------

// __DIR__ 是当前脚本所在目录 (.../opinion/api/trending)
// dirname(__DIR__) 获取上一级目录 (.../opinion/api)
$proxyFile = dirname(__DIR__) . '/proxy.txt';

$selectedProxy = null;
$proxyAuth = null;

if (file_exists($proxyFile)) {
    // 读取文件到数组，忽略空行
    $proxies = file($proxyFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    if (!empty($proxies)) {
        // 随机选择一行
        $randomLine = trim($proxies[array_rand($proxies)]);
        
        // 解析格式: IP:Port:User:Pass
        $parts = explode(':', $randomLine);
        
        // 格式校验
        if (count($parts) >= 2) {
            // IP:Port
            $selectedProxy = $parts[0] . ':' . $parts[1];
            
            // User:Pass (如果存在)
            if (count($parts) >= 4) {
                $proxyAuth = $parts[2] . ':' . $parts[3];
            }
        }
    }
} else {
    // 如果找不到文件，输出错误方便调试
    http_response_code(500);
    echo json_encode([
        'code' => 500, 
        'msg' => 'Configuration Error: proxy.txt not found',
        'path_looked_for' => $proxyFile
    ]);
    exit;
}

if (!$selectedProxy) {
    http_response_code(500);
    echo json_encode(['code' => 500, 'msg' => 'No valid proxy found in file.']);
    exit;
}

// ---------------------------------------------------------
// 第二步：构建 API URL
// ---------------------------------------------------------

$baseUrl = "https://proxy.opinion.trade:8443/api/bsc/api/v2/topic";

// 默认参数
$defaultParams = [
    'limit'         => 10,
    'sortBy'        => 1,
    'chainId'       => 56,
    'status'        => 2,
    'isShow'        => 1,
    'topicType'     => 2,
    'indicatorType' => 2,
    'page'          => 1
];

// 合并参数
$params = array_merge($defaultParams, $_GET);
$targetUrl = $baseUrl . '?' . http_build_query($params);

// ---------------------------------------------------------
// 第三步：发起 cURL 请求
// ---------------------------------------------------------

$ch = curl_init();

curl_setopt($ch, CURLOPT_URL, $targetUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 20); // 代理可能较慢，建议稍微增加超时时间

// SSL 设置
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

// 伪装 User-Agent
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');

// === 配置代理 ===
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
        'error' => $curlError
    ]);
} else {
    http_response_code($httpCode);
    echo $response;
}
?>