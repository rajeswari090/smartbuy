<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$product_id = intval($_GET['product_id'] ?? 0);
if (!$product_id) {
    echo json_encode(["success" => false, "message" => "Product ID required"]);
    exit;
}

// Path to Python (update if needed, e.g., full path like 'C:/Python39/python.exe')
$python_path = 'python';  // Or 'C:/xampp/htdocs/yourproject/env/Scripts/python.exe' if using venv
$script_path = __DIR__ . '/summarize_reviews.py';

// Call Python script
$command = escapeshellcmd("$python_path $script_path $product_id");
$output = shell_exec($command);

echo $output ? $output : json_encode(["success" => false, "message" => "Failed to generate summary"]);
?>