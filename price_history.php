<?php
// price_history.php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");

$host = 'localhost';
$dbname = 'smartbuy';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    if (isset($_GET['product_id'])) {
        $product_id = intval($_GET['product_id']);
        
        $stmt = $pdo->prepare("
            SELECT price, recorded_at 
            FROM price_history 
            WHERE product_id = ? 
            ORDER BY recorded_at ASC
        ");
        $stmt->execute([$product_id]);
        $priceHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'product_id' => $product_id,   // 🔥 IMPORTANT FIX
            'priceHistory' => $priceHistory
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Product ID is required'
        ]);
    }
    
} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
