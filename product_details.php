<?php
// product_details_enhanced.php - Enhanced product details with multi-platform pricing
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

require 'db.php';

$product_id = intval($_GET['product_id'] ?? 0);

if (!$product_id) {
    echo json_encode(["success" => false, "message" => "No product ID provided"]);
    exit;
}

try {
    // Fetch product details
    $productQuery = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $productQuery->bind_param("i", $product_id);
    $productQuery->execute();
    $productResult = $productQuery->get_result();
    $product = $productResult->num_rows > 0 ? $productResult->fetch_assoc() : null;

    if (!$product) {
        echo json_encode(["success" => false, "message" => "Product not found"]);
        exit;
    }

    // Fetch price history
    $historyQuery = $conn->prepare("SELECT price, recorded_at FROM price_history WHERE product_id = ? ORDER BY recorded_at ASC");
    $historyQuery->bind_param("i", $product_id);
    $historyQuery->execute();
    $historyResult = $historyQuery->get_result();
    $price_history = $historyResult->fetch_all(MYSQLI_ASSOC);

    // Fetch reviews
    $reviewQuery = $conn->prepare("SELECT reviewer_name, rating, title, review_text, verified_purchase, created_at FROM reviews WHERE product_id = ?");
    $reviewQuery->bind_param("i", $product_id);
    $reviewQuery->execute();
    $reviewResult = $reviewQuery->get_result();
    $reviews = $reviewResult->fetch_all(MYSQLI_ASSOC);

    // Fetch AI insights with multi-platform prices
    $aiQuery = $conn->prepare("
        SELECT 
            review_summary, 
            buy_recommendation,
            price_forecast,
            amazon_price, amazon_url, amazon_rating,
            flipkart_price, flipkart_url, flipkart_rating,
            croma_price, croma_url, croma_rating,
            reliance_price, reliance_url, reliance_rating,
            vijay_sales_price, vijay_sales_url, vijay_sales_rating,
            tata_cliq_price, tata_cliq_url, tata_cliq_rating
        FROM ai_insights 
        WHERE product_id = ?
    ");
    $aiQuery->bind_param("i", $product_id);
    $aiQuery->execute();
    $aiResult = $aiQuery->get_result();
    $ai_insight = $aiResult->num_rows > 0 ? $aiResult->fetch_assoc() : null;

    // Fetch platform logos
    $platformQuery = $conn->query("SELECT platform_name, logo_url FROM platform_mappings WHERE is_active = 1");
    $platforms = [];
    while ($row = $platformQuery->fetch_assoc()) {
        $platforms[$row['platform_name']] = $row['logo_url'];
    }

    // Build platform prices array with all available data
    $platform_prices = [];
    
    if ($ai_insight) {
        $platform_list = [
            ['name' => 'Amazon', 'price' => 'amazon_price', 'url' => 'amazon_url', 'rating' => 'amazon_rating'],
            ['name' => 'Flipkart', 'price' => 'flipkart_price', 'url' => 'flipkart_url', 'rating' => 'flipkart_rating'],
            ['name' => 'Croma', 'price' => 'croma_price', 'url' => 'croma_url', 'rating' => 'croma_rating'],
            ['name' => 'Reliance Digital', 'price' => 'reliance_price', 'url' => 'reliance_url', 'rating' => 'reliance_rating'],
            ['name' => 'Vijay Sales', 'price' => 'vijay_sales_price', 'url' => 'vijay_sales_url', 'rating' => 'vijay_sales_rating'],
            ['name' => 'Tata Cliq', 'price' => 'tata_cliq_price', 'url' => 'tata_cliq_url', 'rating' => 'tata_cliq_rating']
        ];
        
        foreach ($platform_list as $platform) {
            $price = $ai_insight[$platform['price']];
            $url = $ai_insight[$platform['url']];
            
            if ($price !== null && $price > 0) {
                $platform_prices[] = [
                    'platform' => $platform['name'],
                    'price' => floatval($price),
                    'url' => $url,
                    'rating' => floatval($ai_insight[$platform['rating']] ?? 0),
                    'logo' => $platforms[$platform['name']] ?? ''
                ];
            }
        }
        
        // Sort by price (lowest first)
        usort($platform_prices, function($a, $b) {
            return $a['price'] <=> $b['price'];
        });
    }

    // Prepare response
    $response = [
        "success" => true,
        "product" => $product,
        "price_history" => $price_history,
        "reviews" => $reviews,
        "ai_insight" => $ai_insight ?: [
            "review_summary" => "No summary available yet",
            "buy_recommendation" => "Analyzing market trends..."
        ],
        "platform_prices" => $platform_prices,
        "best_price" => count($platform_prices) > 0 ? $platform_prices[0] : null
    ];

    echo json_encode($response, JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Error fetching product details: " . $e->getMessage()
    ]);
    error_log("Product details error for ID $product_id: " . $e->getMessage());
} finally {
    if (isset($conn)) $conn->close();
}
?>