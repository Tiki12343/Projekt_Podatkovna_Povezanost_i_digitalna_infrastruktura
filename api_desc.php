<?php
header('Content-Type: application/json');

define('RAWG_API_KEY', '4982a0f236794f90bcfb527bc000136b');
define('RAWG_BASE_URL', 'https://api.rawg.io/api');

$id = isset($_GET['id']) ? $_GET['id'] : '';

if (!$id) {
    echo json_encode(['description' => '']);
    exit;
}

$url = RAWG_BASE_URL . '/games/' . urlencode($id) . '?key=' . RAWG_API_KEY;

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL            => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 10,
    CURLOPT_HTTPHEADER     => ['User-Agent: NintendoShop/1.0'],
]);
$res  = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($code !== 200) {
    echo json_encode(['description' => '']);
    exit;
}

$data = json_decode($res, true);
$desc = strip_tags($data['description'] ?? '');
$desc = mb_substr($desc, 0, 600);

echo json_encode(['description' => $desc]);
