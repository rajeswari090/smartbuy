<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$product_id = intval($_GET['product_id'] ?? 0);
if (!$product_id) {
    echo json_encode(["success" => false, "message" => "Product ID required"]);
    exit;
}

$python_path = 'python';  // Or full path, e.g., 'C:/xampp/htdocs/smartbuy/env/Scripts/python.exe'
$script_path = __DIR__ . '/price_comparison.py';

$command = escapeshellcmd("$python_path $script_path $product_id");
$output = shell_exec($command);

echo $output ? $output : json_encode(["success" => false, "message" => "Failed to fetch prices"]);
?>