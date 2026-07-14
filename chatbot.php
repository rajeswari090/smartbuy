<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

require_once 'db.php';

// Get request data
$data = json_decode(file_get_contents('php://input'), true);
$message = trim($data['message'] ?? '');
$language = $data['language'] ?? 'en';
$conversationHistory = $data['conversationHistory'] ?? [];
$userId = $data['user_id'] ?? 1;

if ($message === '') {
    echo json_encode(['text' => 'Please type a message.', 'products' => [], 'intent' => 'error']);
    exit;
}

// Enhanced Multilingual Translations
$translations = [
    'en' => [
        'greeting' => 'Hello! I\'m your SmartBuy AI Assistant. I can help you find products, place orders, check offers, and answer any questions!',
        'found_products' => 'Here are the products I found for you:',
        'no_products' => 'I couldn\'t find any products matching your request. Would you like to see our popular items?',
        'order_success' => '✅ Order placed successfully! Your order ID is #{orderId}. Expected delivery in 3-5 business days.',
        'order_confirm' => 'I found this product for you. Would you like to place an order?',
        'processing_order' => 'Processing your order...',
        'added_to_cart' => '✅ Added to cart! Would you like to continue shopping or proceed to checkout?',
        'offers_available' => '🎉 Great! Here are the current offers:',
        'no_offers' => 'No active offers at the moment. Check back soon!',
        'need_help' => 'I\'m here to help! You can ask me to search for products, place orders, check offers, or answer any shopping questions.',
        'confirm_yes' => 'Great! Placing your order for #{productName}...',
        'confirm_question' => 'Please confirm: Do you want to order #{productName}?',
        'search_products' => 'Sure! Let me search for products for you. What type of products are you looking for?',
        'compare_products' => 'I can help you compare products. Please tell me which products you\'d like to compare.',
        'order_status' => 'I\'ll check your order status. Please provide your order ID or tell me which order you\'re asking about.',
        'order_not_found' => 'I couldn\'t find any orders for you. Would you like to browse our products?',
    ],
    'hi' => [
        'greeting' => 'नमस्ते! मैं आपका SmartBuy AI सहायक हूं। मैं उत्पाद खोजने, ऑर्डर देने, ऑफर देखने और किसी भी सवाल का जवाब देने में मदद कर सकता हूं!',
        'found_products' => 'यहां वे उत्पाद हैं जो मुझे आपके लिए मिले:',
        'no_products' => 'मुझे आपके अनुरोध से मेल खाने वाले उत्पाद नहीं मिले। क्या आप हमारे लोकप्रिय आइटम देखना चाहेंगे?',
        'order_success' => '✅ ऑर्डर सफलतापूर्वक दिया गया! आपका ऑर्डर ID #{orderId} है। 3-5 कार्य दिवसों में डिलीवरी की उम्मीद है।',
        'order_confirm' => 'मुझे आपके लिए यह उत्पाद मिला। क्या आप ऑर्डर देना चाहेंगे?',
        'processing_order' => 'आपका ऑर्डर प्रोसेस हो रहा है...',
        'added_to_cart' => '✅ कार्ट में जोड़ा गया! क्या आप खरीदारी जारी रखना चाहते हैं या चेकआउट करना चाहते हैं?',
        'offers_available' => '🎉 बढ़िया! यहां वर्तमान ऑफर हैं:',
        'no_offers' => 'इस समय कोई सक्रिय ऑफर नहीं है। जल्द ही वापस देखें!',
        'need_help' => 'मैं मदद के लिए यहां हूं! आप मुझसे उत्पाद खोजने, ऑर्डर देने, ऑफर देखने या किसी भी शॉपिंग सवाल का जवाब पूछ सकते हैं।',
        'confirm_yes' => 'बढ़िया! #{productName} का आपका ऑर्डर दिया जा रहा है...',
        'confirm_question' => 'कृपया पुष्टि करें: क्या आप #{productName} का ऑर्डर देना चाहते हैं?',
        'search_products' => 'जरूर! मैं आपके लिए उत्पाद खोजता हूं। आप किस प्रकार के उत्पाद ढूंढ रहे हैं?',
        'compare_products' => 'मैं आपको उत्पादों की तुलना करने में मदद कर सकता हूं। कृपया मुझे बताएं कि आप किन उत्पादों की तुलना करना चाहते हैं।',
        'order_status' => 'मैं आपकी ऑर्डर स्थिति जांचूंगा। कृपया अपना ऑर्डर आईडी प्रदान करें या मुझे बताएं कि आप किस ऑर्डर के बारे में पूछ रहे हैं।',
        'order_not_found' => 'मुझे आपके लिए कोई ऑर्डर नहीं मिला। क्या आप हमारे उत्पाद ब्राउज़ करना चाहेंगे?',
    ],
    'ta' => [
        'greeting' => 'வணக்கம்! நான் உங்கள் SmartBuy AI உதவியாளர். நான் தயாரிப்புகளை கண்டுபிடிக்க, ஆர்டர் செய்ய, சலுகைகளை சரிபார்க்க மற்றும் எந்த கேள்விக்கும் பதிலளிக்க உதவ முடியும்!',
        'found_products' => 'உங்களுக்காக நான் கண்டுபிடித்த தயாரிப்புகள் இங்கே:',
        'no_products' => 'உங்கள் கோரிக்கைக்கு பொருந்தும் தயாரிப்புகள் எதையும் என்னால் கண்டுபிடிக்க முடியவில்லை. நமது பிரபலமான பொருட்களைப் பார்க்க விரும்புகிறீர்களா?',
        'order_success' => '✅ ஆர்டர் வெற்றிகரமாக வைக்கப்பட்டது! உங்கள் ஆர்டர் ID #{orderId}. 3-5 வணிக நாட்களில் டெலிவரி எதிர்பார்க்கப்படுகிறது.',
        'order_confirm' => 'உங்களுக்காக இந்த தயாரிப்பை கண்டேன். ஆர்டர் செய்ய விரும்புகிறீர்களா?',
        'processing_order' => 'உங்கள் ஆர்டர் செயலாக்கப்படுகிறது...',
        'added_to_cart' => '✅ கார்ட்டில் சேர்க்கப்பட்டது! தொடர்ந்து ஷாப்பிங் செய்ய விரும்புகிறீர்களா அல்லது செக்அவுட் செய்ய விரும்புகிறீர்களா?',
        'offers_available' => '🎉 அருமை! தற்போதைய சலுகைகள் இங்கே:',
        'no_offers' => 'தற்போது செயலில் உள்ள சலுகைகள் இல்லை. விரைவில் மீண்டும் பாருங்கள்!',
        'need_help' => 'உதவ நான் இங்கே இருக்கிறேன்! தயாரிப்புகளை தேட, ஆர்டர் செய்ய, சலுகைகளை பார்க்க அல்லது ஷாப்பிங் கேள்விகளுக்கு பதிலளிக்க என்னிடம் கேட்கலாம்.',
        'confirm_yes' => 'அருமை! #{productName}க்கான உங்கள் ஆர்டர் வைக்கப்படுகிறது...',
        'confirm_question' => 'தயவு செய்து உறுதிப்படுத்தவும்: #{productName}ஐ ஆர்டர் செய்ய விரும்புகிறீர்களா?',
        'search_products' => 'நிச்சயமாக! நான் உங்களுக்காக தயாரிப்புகளை தேடுகிறேன். நீங்கள் எந்த வகையான தயாரிப்புகளைத் தேடுகிறீர்கள்?',
        'compare_products' => 'நான் தயாரிப்புகளை ஒப்பிட உதவ முடியும். எந்த தயாரிப்புகளை ஒப்பிட விரும்புகிறீர்கள் என்று சொல்லுங்கள்.',
        'order_status' => 'உங்கள் ஆர்டர் நிலையைப் பார்க்கிறேன். உங்கள் ஆர்டர் ஐடியை வழங்கவும் அல்லது நீங்கள் எந்த ஆர்டரைக் கேட்கிறீர்கள் என்று சொல்லுங்கள்.',
        'order_not_found' => 'உங்களுக்காக எந்த ஆர்டர்களும் எனக்கு கிடைக்கவில்லை. நீங்கள் எங்கள் தயாரிப்புகளைப் பார்க்க விரும்புகிறீர்களா?',
    ],
    'te' => [
        'greeting' => 'నమస్కారం! నేను మీ SmartBuy AI సహాయకుడిని. నేను ఉత్పత్తులను కనుగొనడానికి, ఆర్డర్లు చేయడానికి, ఆఫర్లను తనిఖీ చేయడానికి మరియు ఏదైనా ప్రశ్నకు సమాధానం ఇవ్వడానికి సహాయపడగలను!',
        'found_products' => 'మీ కోసం నేను కనుగొన్న ఉత్పత్తులు ఇక్కడ ఉన్నాయి:',
        'no_products' => 'మీ అభ్యర్థనకు సరిపోలే ఉత్పత్తులు ఏవీ దొరకలేదు. మా ప్రసిద్ధ వస్తువులను చూడాలనుకుంటున్నారా?',
        'order_success' => '✅ ఆర్డర్ విజయవంతంగా చేయబడింది! మీ ఆర్డర్ ID #{orderId}. 3-5 వ్యాపార దినాల్లో డెలివరీ ఆశించబడుతోంది.',
        'order_confirm' => 'మీ కోసం ఈ ఉత్పత్తిని కనుగొన్నాను. ఆర్డర్ చేయాలనుకుంటున్నారా?',
        'processing_order' => 'మీ ఆర్డర్ ప్రాసెస్ అవుతోంది...',
        'added_to_cart' => '✅ కార్ట్‌కు జోడించబడింది! షాపింగ్ కొనసాగించాలనుకుంటున్నారా లేదా చెక్అవుట్ చేయాలనుకుంటున్నారా?',
        'offers_available' => '🎉 గొప్పది! ప్రస్తుత ఆఫర్లు ఇక్కడ ఉన్నాయి:',
        'no_offers' => 'ప్రస్తుతం చురుకుగా ఉన్న ఆఫర్లు లేవు. త్వరలో తిరిగి చూడండి!',
        'need_help' => 'సహాయం కోసం నేను ఇక్కడ ఉన్నాను! ఉత్పత్తులను శోధించడానికి, ఆర్డర్లు చేయడానికి, ఆఫర్లను చూడటానికి లేదా షాపింగ్ ప్రశ్నలకు సమాధానం ఇవ్వడానికి మీరు నన్ను అడగవచ్చు.',
        'confirm_yes' => 'గొప్ప! #{productName} కోసం మీ ఆర్డర్ ప్లేస్ చేయబడుతోంది...',
        'confirm_question' => 'దయచేసి నిర్ధారించండి: మీరు #{productName}ని ఆర్డర్ చేయాలనుకుంటున్నారా?',
        'search_products' => 'ఖచ్చితంగా! నేను మీ కోసం ఉత్పత్తులను శోధిస్తాను. మీరు ఎలాంటి ఉత్పత్తులను వెతుకుతున్నారు?',
        'compare_products' => 'నేను మీకు ఉత్పత్తులను సరిపోల్చడంలో సహాయపడగలను. దయచేసి మీరు ఏ ఉత్పత్తులను సరిపోల్చాలనుకుంటున్నారో చెప్పండి.',
        'order_status' => 'నేను మీ ఆర్డర్ స్థితిని తనిఖీ చేస్తాను. దయచేసి మీ ఆర్డర్ IDని అందించండి లేదా మీరు ఏ ఆర్డర్ గురించి అడుగుతున్నారో చెప్పండి.',
        'order_not_found' => 'మీ కోసం నాకు ఆర్డర్లు ఏవీ లభించలేదు. మీరు మా ఉత్పత్తులను బ్రౌజ్ చేయాలనుకుంటున్నారా?',
    ]
];

function t($key, $lang, $replacements = []) {
    global $translations;
    $text = $translations[$lang][$key] ?? $translations['en'][$key] ?? $key;
    foreach ($replacements as $k => $v) {
        $text = str_replace('{' . $k . '}', $v, $text);
    }
    return $text;
}

// Enhanced multilingual intent detection with conversation context
function detectIntent($message, $language, $conversationHistory = []) {
    $msg = mb_strtolower(trim($message), 'UTF-8');
    
    // Enhanced intent detection patterns
    $intentPatterns = [
        'search_product' => [
            'search', 'find', 'look for', 'show me', 'browse', 'products', 'items', 'buy', 'purchase',
            'search products', 'find products', 'look for products', 'show products'
        ],
        'compare_products' => [
            'compare', 'comparison', 'difference between', 'vs', 'versus', 'which is better',
            'compare products', 'product comparison'
        ],
        'check_offers' => [
            'offers', 'deals', 'discounts', 'sales', 'promotions', 'coupons',
            'check offers', 'any offers', 'current deals', 'special offers'
        ],
        'order_status' => [
            'order status', 'track order', 'where is my order', 'order tracking', 'delivery status',
            'my orders', 'order update', 'when will i receive'
        ],
        'greeting' => [
            'hello', 'hi', 'hey', 'namaste', 'vanakkam', 'namaskar', 'good morning', 'good afternoon', 'good evening'
        ],
        'order' => [
            'order', 'buy', 'purchase', 'place order', 'want to buy', 'i want', 'get this'
        ]
    ];
    
    // Check each intent category
    foreach ($intentPatterns as $intent => $patterns) {
        foreach ($patterns as $pattern) {
            if (stripos($msg, $pattern) !== false) {
                return $intent;
            }
        }
    }
    
    // Check for confirmation patterns
    $confirmationPatterns = [
        'yes', 'ok', 'okay', 'confirm', 'yeah', 'yep', 'sure', 'go ahead', 'place order', 'do it',
        'हाँ', 'हां', 'ठीक', 'कन्फर्म', 'जी हाँ', 'जी', 'सही', 'अवश्य',
        'ஆம்', 'சரி', 'உறுதி', 'செய்', 'ஆகட்டும்', 'நிச்சயம்',
        'అవును', 'సరే', 'నిర్ధారించండి', 'చేయండి', 'ఆమోదం'
    ];
    
    foreach ($confirmationPatterns as $pattern) {
        if (strpos($msg, $pattern) !== false) {
            // Check if this is a confirmation response to order
            $lastAssistantMessage = '';
            for ($i = count($conversationHistory) - 1; $i >= 0; $i--) {
                if ($conversationHistory[$i]['role'] === 'assistant') {
                    $lastAssistantMessage = strtolower($conversationHistory[$i]['content']);
                    break;
                }
            }
            
            $confirmationKeywords = ['place an order', 'would you like', 'confirm', 'order', 'ऑर्डर', 'ஆர்டர்', 'ఆర్డర్'];
            foreach ($confirmationKeywords as $keyword) {
                if (strpos($lastAssistantMessage, $keyword) !== false) {
                    return 'confirm_order';
                }
            }
            
            $lastProduct = getLastShownProduct($conversationHistory);
            if ($lastProduct) {
                return 'confirm_order';
            }
        }
    }
    
    return 'general';
}

// Smart product search (keep your existing function)
function searchProducts($conn, $query, $limit = 10) {
    // Your existing searchProducts function remains the same
    try {
        $conditions = [];
        $params = [];
        $types = '';
        
        if (!empty($query)) {
            $keywords = explode(' ', $query);
            $searchConditions = [];
            foreach ($keywords as $keyword) {
                if (strlen($keyword) > 2) {
                    $like = "%" . $keyword . "%";
                    $searchConditions[] = "(name LIKE ? OR description LIKE ? OR brand LIKE ? OR category LIKE ?)";
                    $params = array_merge($params, [$like, $like, $like, $like]);
                    $types .= 'ssss';
                }
            }
            if (!empty($searchConditions)) {
                $conditions[] = '(' . implode(' OR ', $searchConditions) . ')';
            }
        }
        
        $whereClause = empty($conditions) ? '1=1' : implode(' AND ', $conditions);
        
        $sql = "SELECT id, name, description, brand, category, price, original_price, rating, review_count, image, stock 
                FROM products 
                WHERE $whereClause 
                ORDER BY rating DESC, review_count DESC, price ASC 
                LIMIT ?";
        
        $params[] = $limit;
        $types .= 'i';
        
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            error_log("SQL Prepare error: " . $conn->error);
            return [];
        }
        
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        $products = [];
        while ($row = $result->fetch_assoc()) {
            $products[] = [
                'id' => (int)$row['id'],
                'name' => $row['name'],
                'brand' => $row['brand'],
                'category' => $row['category'],
                'description' => substr($row['description'], 0, 100) . (strlen($row['description']) > 100 ? '...' : ''),
                'price' => (float)$row['price'],
                'originalPrice' => $row['original_price'] ? (float)$row['original_price'] : null,
                'rating' => (float)$row['rating'],
                'reviews' => (int)$row['review_count'],
                'image' => $row['image'],
                'inStock' => (int)$row['stock'] > 0
            ];
        }
        
        return $products;
    } catch (Exception $e) {
        error_log("Search products error: " . $e->getMessage());
        return [];
    }
}

// Check order status function
function checkOrderStatus($conn, $userId, $orderId = null) {
    try {
        if ($orderId) {
            $stmt = $conn->prepare("SELECT order_id, status, total_amount, created_at, delivery_address 
                                   FROM orders 
                                   WHERE user_id = ? AND (order_id = ? OR id = ?) 
                                   ORDER BY created_at DESC 
                                   LIMIT 1");
            $stmt->bind_param("isi", $userId, $orderId, $orderId);
        } else {
            $stmt = $conn->prepare("SELECT order_id, status, total_amount, created_at, delivery_address 
                                   FROM orders 
                                   WHERE user_id = ? 
                                   ORDER BY created_at DESC 
                                   LIMIT 1");
            $stmt->bind_param("i", $userId);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            return $result->fetch_assoc();
        }
        
        return null;
    } catch (Exception $e) {
        error_log("Check order status error: " . $e->getMessage());
        return null;
    }
}

// Get current offers function
function getCurrentOffers($conn) {
    try {
        $stmt = $conn->prepare("SELECT id, title, description, discount_percentage, valid_until, code 
                               FROM offers 
                               WHERE valid_until >= CURDATE() AND active = 1 
                               ORDER BY discount_percentage DESC 
                               LIMIT 5");
        $stmt->execute();
        $result = $stmt->get_result();
        
        $offers = [];
        while ($row = $result->fetch_assoc()) {
            $offers[] = [
                'id' => (int)$row['id'],
                'title' => $row['title'],
                'description' => $row['description'],
                'discount' => (float)$row['discount_percentage'],
                'validUntil' => $row['valid_until'],
                'code' => $row['code']
            ];
        }
        
        return $offers;
    } catch (Exception $e) {
        error_log("Get offers error: " . $e->getMessage());
        return [];
    }
}

// Get last shown product from conversation history
function getLastShownProduct($conversationHistory) {
    try {
        for ($i = count($conversationHistory) - 1; $i >= 0; $i--) {
            $msg = $conversationHistory[$i];
            if ($msg['role'] === 'assistant' && isset($msg['products']) && !empty($msg['products'])) {
                return $msg['products'][0];
            }
        }
        return null;
    } catch (Exception $e) {
        error_log("Get last shown product error: " . $e->getMessage());
        return null;
    }
}

// Your existing placeOrder function remains the same
function placeOrder($conn, $userId, $productId, $language) {
    // Your existing placeOrder function
    try {
        $stmt = $conn->prepare("SELECT id, name, price, stock, image FROM products WHERE id = ?");
        if ($stmt === false) {
            return ['success' => false, 'message' => 'Database error'];
        }
        
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        
        if (!$product) {
            return ['success' => false, 'message' => 'Product not found'];
        }
        
        if ($product['stock'] <= 0) {
            return ['success' => false, 'message' => 'Product out of stock'];
        }
        
        $orderId = 'ORD' . time() . rand(1000, 9999);
        $status = 'pending';
        $totalAmount = $product['price'];
        $defaultAddress = 'Puducherry, Puducherry, IN';
        $paymentMethod = 'COD';
        
        $stmt = $conn->prepare("INSERT INTO orders (order_id, user_id, total_amount, status, delivery_address, payment_method, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        if ($stmt === false) {
            return ['success' => false, 'message' => 'Database error'];
        }
        
        $stmt->bind_param("sidsss", $orderId, $userId, $totalAmount, $status, $defaultAddress, $paymentMethod);
        
        if ($stmt->execute()) {
            $orderDbId = $conn->insert_id;
            
            $itemStmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, 1, ?)");
            if ($itemStmt) {
                $itemStmt->bind_param("iid", $orderDbId, $productId, $product['price']);
                $itemStmt->execute();
            }
            
            $updateStmt = $conn->prepare("UPDATE products SET stock = stock - 1 WHERE id = ?");
            if ($updateStmt) {
                $updateStmt->bind_param("i", $productId);
                $updateStmt->execute();
            }
            
            return [
                'success' => true,
                'orderId' => $orderId,
                'product' => $product
            ];
        }
        
        return ['success' => false, 'message' => 'Failed to place order'];
    } catch (Exception $e) {
        error_log("Place order error: " . $e->getMessage());
        return ['success' => false, 'message' => 'System error'];
    }
}

// Main processing logic
try {
    if ($conn->connect_error) {
        throw new Exception("Database connection failed");
    }
    
    $intent = detectIntent($message, $language, $conversationHistory);
    $response = ['text' => '', 'products' => [], 'intent' => $intent];
    
    error_log("Detected intent: " . $intent . " for message: " . $message);
    
    switch ($intent) {
        case 'greeting':
            $response['text'] = t('greeting', $language);
            $popularProducts = searchProducts($conn, '', 5);
            if ($popularProducts) {
                $response['products'] = $popularProducts;
            }
            break;
        
        case 'search_product':
            $response['text'] = t('search_products', $language);
            // Show some popular products initially
            $popularProducts = searchProducts($conn, '', 6);
            if ($popularProducts) {
                $response['products'] = $popularProducts;
            }
            break;
        
        case 'compare_products':
            $response['text'] = t('compare_products', $language);
            // Show some products that can be compared
            $products = searchProducts($conn, '', 4);
            if ($products) {
                $response['products'] = $products;
            }
            break;
        
        case 'check_offers':
            $offers = getCurrentOffers($conn);
            if ($offers) {
                $response['text'] = t('offers_available', $language);
                $response['offers'] = $offers;
            } else {
                $response['text'] = t('no_offers', $language);
                // Show some products even if no offers
                $popularProducts = searchProducts($conn, '', 4);
                if ($popularProducts) {
                    $response['products'] = $popularProducts;
                }
            }
            break;
        
        case 'order_status':
            $order = checkOrderStatus($conn, $userId);
            if ($order) {
                $response['text'] = "📦 Order #{$order['order_id']} is currently '{$order['status']}'. " .
                                   "Placed on " . date('M j, Y', strtotime($order['created_at'])) . ". " .
                                   "Total: ₹{$order['total_amount']}.";
                $response['order'] = $order;
            } else {
                $response['text'] = t('order_not_found', $language);
                $popularProducts = searchProducts($conn, '', 4);
                if ($popularProducts) {
                    $response['products'] = $popularProducts;
                }
            }
            break;
        
        case 'confirm_order':
            // Your existing confirm_order logic
            $lastProduct = getLastShownProduct($conversationHistory);
            
            if (!$lastProduct) {
                $products = searchProducts($conn, '', 1);
                if ($products) {
                    $lastProduct = $products[0];
                }
            }
            
            if ($lastProduct) {
                $response['text'] = t('confirm_yes', $language, ['productName' => $lastProduct['name']]);
                $orderResult = placeOrder($conn, $userId, $lastProduct['id'], $language);
                if ($orderResult['success']) {
                    $response['text'] = t('order_success', $language, ['orderId' => $orderResult['orderId']]);
                    $response['intent'] = 'order_success';
                    $response['order_id'] = $orderResult['orderId'];
                    $response['products'] = [$lastProduct];
                } else {
                    $response['text'] = 'Failed to place order: ' . $orderResult['message'];
                    $response['intent'] = 'order_failed';
                }
            } else {
                $response['text'] = 'I couldn\'t find the product to order. Please specify which product you want to order.';
                $response['intent'] = 'order_failed';
            }
            break;
        
        case 'order':
            $products = searchProducts($conn, $message, 5);
            if ($products) {
                $product = $products[0];
                $response['text'] = t('order_confirm', $language);
                $response['products'] = [$product];
                $response['intent'] = 'order_pending';
                $response['pending_product_id'] = $product['id'];
            } else {
                $response['text'] = t('no_products', $language);
                $popularProducts = searchProducts($conn, '', 5);
                if ($popularProducts) {
                    $response['products'] = $popularProducts;
                }
            }
            break;
        
        case 'general':
        default:
            // Try to search for products based on the message
            $products = searchProducts($conn, $message, 5);
            if ($products) {
                $response['text'] = t('found_products', $language);
                $response['products'] = $products;
            } else {
                $response['text'] = t('need_help', $language);
                $popularProducts = searchProducts($conn, '', 5);
                if ($popularProducts) {
                    $response['products'] = $popularProducts;
                }
            }
            break;
    }
    
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    error_log("Main chatbot error: " . $e->getMessage());
    echo json_encode([
        'text' => 'Sorry, I encountered an error. Please try again.',
        'products' => [],
        'intent' => 'error'
    ], JSON_UNESCAPED_UNICODE);
}

if (isset($conn)) {
    $conn->close();
}