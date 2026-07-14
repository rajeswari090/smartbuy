-- smartbuy.sql
-- Database schema for SmartBuy 2.0, an AI-powered e-commerce platform
-- Created for B.Tech final year mini project
-- Database setup with UTF-8 encoding for international support
CREATE DATABASE IF NOT EXISTS smartbuy CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smartbuy;

-- USERS: Stores user information for authentication
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fullname VARCHAR(255) NOT NULL,
  email VARCHAR(255) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- PRODUCTS: Stores product details with added description and brand
CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  description TEXT,
  category VARCHAR(100),
  brand VARCHAR(100),
  price DECIMAL(12,2) NOT NULL,
  original_price DECIMAL(12,2),
  rating DECIMAL(3,2) DEFAULT 0,
  review_count INT DEFAULT 0,
  image TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- PRICE HISTORY: Logs every price change via triggers
CREATE TABLE IF NOT EXISTS price_history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  price DECIMAL(12,2) NOT NULL,
  recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- REVIEWS: Unified table for user reviews with AI analysis fields
CREATE TABLE IF NOT EXISTS reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  user_id INT DEFAULT NULL,
  reviewer_name VARCHAR(100) NOT NULL,
  rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  title VARCHAR(200),
  review_text TEXT,
  verified_purchase BOOLEAN DEFAULT TRUE,
  sentiment VARCHAR(20) DEFAULT NULL,
  fake_flag TINYINT(1) DEFAULT 0,
  analyzed TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- PRICE PREDICTIONS: Stores predictions from ML models (including ARIMA and Prophet)
CREATE TABLE IF NOT EXISTS price_predictions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  model VARCHAR(50), -- 'linear_regression', 'decision_tree', 'arima', 'prophet'
  predicted_price DECIMAL(12,2),
  predict_for_date DATE,
  generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  trained_from TIMESTAMP NULL,
  trained_to TIMESTAMP NULL,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- AI INSIGHTS: Stores AI-generated summaries for fast frontend access
CREATE TABLE IF NOT EXISTS ai_insights (
  product_id INT PRIMARY KEY,
  price_trend TEXT,
  review_summary TEXT,
  fake_reviews TINYINT(1) DEFAULT 0,
  longevity VARCHAR(50),
  last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- CART: Stores user cart items
CREATE TABLE IF NOT EXISTS cart (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT DEFAULT 1,
  added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- TRIGGERS: Automatically log price changes
DELIMITER $$
CREATE TRIGGER trg_product_price_insert
AFTER INSERT ON products FOR EACH ROW
BEGIN
  INSERT INTO price_history (product_id, price, recorded_at) VALUES (NEW.id, NEW.price, NOW());
END$$

CREATE TRIGGER trg_product_price_update
AFTER UPDATE ON products FOR EACH ROW
BEGIN
  IF OLD.price <> NEW.price THEN
    INSERT INTO price_history (product_id, price, recorded_at) VALUES (NEW.id, NEW.price, NOW());
  END IF;
END$$

-- TRIGGER: Simulate AI analysis for reviews (sentiment and fake flag)
CREATE TRIGGER trg_review_sentiment
AFTER INSERT ON reviews FOR EACH ROW
BEGIN
  UPDATE reviews
  SET sentiment = CASE
      WHEN NEW.rating >= 4 THEN 'Positive'
      WHEN NEW.rating = 3 THEN 'Neutral'
      ELSE 'Negative'
    END,
    fake_flag = CASE
      WHEN NEW.verified_purchase = FALSE THEN 1
      ELSE 0
    END,
    analyzed = 1
  WHERE id = NEW.id;
END$$
DELIMITER ;

-- SAMPLE DATA: Insert 20 products
INSERT INTO products (name, description, brand, price, image) VALUES
('Apple iPhone 15 Pro', 'Latest smartphone with A17 Pro chip, titanium frame, and advanced camera system.', 'Apple', 999.00, 'images/iphone-15-pro-max.jpg'),
('Samsung Galaxy S24 Ultra', 'Flagship Android phone with S Pen, 200MP camera, and AI features.', 'Samsung', 1299.00, 'galaxys24.jpg'),
('Sony WH-1000XM5 Headphones', 'Noise-cancelling over-ear headphones with 30-hour battery life.', 'Sony', 349.00, 'wh1000xm5.jpg'),
('Bose QuietComfort Earbuds', 'True wireless earbuds with immersive sound and world-class noise cancellation.', 'Bose', 179.00, 'qc_earbuds.jpg'),
('Dell XPS 13 Laptop', 'Ultrabook with Intel Core i7, 16GB RAM, and stunning InfinityEdge display.', 'Dell', 1099.00, 'xps13.jpg'),
('HP Pavilion Gaming Desktop', 'Gaming PC with RTX 3060 GPU, AMD Ryzen 5, and RGB lighting.', 'HP', 899.00, 'pavilion_gaming.jpg'),
('Levi''s 501 Original Fit Jeans', 'Classic straight-leg jeans in 5-pocket style, made from premium denim.', 'Levi''s', 69.50, 'levis501.jpg'),
('Nike Air Force 1 Sneakers', 'Iconic low-top sneakers with leather upper and Air cushioning.', 'Nike', 109.99, 'airforce1.jpg'),
('Adidas Ultraboost Shoes', 'Running shoes with responsive Boost foam and Primeknit upper.', 'Adidas', 179.99, 'ultraboost.jpg'),
('Ray-Ban Wayfarer Sunglasses', 'Timeless acetate frames with polarized lenses for UV protection.', 'Ray-Ban', 159.00, 'wayfarer.jpg'),
('Dyson V15 Detect Vacuum', 'Cordless stick vacuum with laser dust detection and 60-min runtime.', 'Dyson', 699.00, 'v15_vacuum.jpg'),
('Instant Pot Duo 7-in-1', 'Multi-cooker for pressure cooking, slow cooking, and more.', 'Instant Pot', 99.99, 'duo7.jpg'),
('Philips Air Fryer XXL', 'Smart air fryer with 7.3L capacity and app control.', 'Philips', 179.00, 'airfryer_xxl.jpg'),
('KitchenAid Stand Mixer', '5.5-quart tilt-head mixer with 10 speeds and attachments.', 'KitchenAid', 349.00, 'stand_mixer.jpg'),
('Samsung 55" QLED TV', '4K UHD smart TV with Quantum HDR and voice assistants.', 'Samsung', 799.00, 'qled55.jpg'),
('LG OLED 65" TV', 'Self-lit OLED display for perfect blacks and Dolby Vision.', 'LG', 1499.00, 'oled65.jpg'),
('Apple Watch Series 9', 'Smartwatch with ECG, blood oxygen sensor, and double-tap gesture.', 'Apple', 399.00, 'watch9.jpg'),
('Fitbit Charge 6', 'Fitness tracker with GPS, heart rate, and 7-day battery.', 'Fitbit', 159.99, 'charge6.jpg'),
('Sony PlayStation 5', 'Next-gen console with 4K gaming, SSD storage, and DualSense controller.', 'Sony', 499.00, 'ps5.jpg'),
('Nintendo Switch OLED', 'Hybrid console with 7" OLED screen and improved battery life.', 'Nintendo', 349.00, 'switch_oled.jpg');

-- SAMPLE DATA: Insert 50 reviews
INSERT INTO reviews (product_id, reviewer_name, rating, title, review_text, verified_purchase) VALUES
-- iPhone 15 Pro (ID 1)
(1, 'Rahul Sharma', 5, 'Best Phone Ever!', 'Upgraded from iPhone 12 and the camera is mind-blowing. Battery lasts all day. Worth every penny! Verified purchase.', TRUE),
(1, 'Priya Patel', 4, 'Great but Pricey', 'Love the titanium build, but wish it had a charger included. Performance is top-notch.', TRUE),
(1, 'Amit Kumar', 3, 'Good, Needs More Storage Options', 'Runs smooth, but 128GB base model fills up fast with 4K videos.', FALSE),
(1, 'Sneha Reddy', 5, 'Seamless Upgrade', 'Dynamic Island is fun! Face ID works perfectly in low light. Highly recommend.', TRUE),
-- Galaxy S24 Ultra (ID 2)
(2, 'Vikram Singh', 5, 'AI Magic!', 'The Galaxy AI features like photo editing are game-changers. S Pen is still the best.', TRUE),
(2, 'Anita Desai', 2, 'Overheats During Gaming', 'Screen is gorgeous, but gets hot after 30 mins of PUBG. Disappointing for the price.', TRUE),
(2, 'Rajesh Menon', 4, 'Solid All-Rounder', 'Battery improved over S23. Camera zoom is insane at 100x.', TRUE),
(2, 'Kavita Bose', 5, 'Love the Customization', 'One UI is so flexible. DeX mode turns it into a laptop!', FALSE),
-- Sony WH-1000XM5 (ID 3)
(3, 'Deepak Gupta', 5, 'Ultimate Noise Cancellation', 'Blocks out office noise completely. Sound quality is audiophile-level.', TRUE),
(3, 'Meera Nair', 4, 'Comfortable for Long Wear', 'Fits perfectly, but app could be better for EQ tweaks.', TRUE),
-- Bose QuietComfort Earbuds (ID 4)
(4, 'Suresh Iyer', 5, 'True Wireless Bliss', 'ANC is better than AirPods. Fit is secure during runs.', TRUE),
(4, 'Lakshmi Rao', 3, 'Battery Drains Fast', 'Sound is great, but only 6 hours with ANC on.', FALSE),
-- Dell XPS 13 (ID 5)
(5, 'Arjun Pillai', 5, 'Portable Powerhouse', 'Lightweight and the display is razor-sharp. Perfect for coding on the go.', TRUE),
(5, 'Neha Joshi', 4, 'Fan Noise Issue', 'Build quality premium, but fans kick in during video edits.', TRUE),
(5, 'Karan Malhotra', 5, 'MacBook Killer', 'Windows Hello is fast. Battery lasts 10+ hours.', TRUE),
-- HP Pavilion Gaming Desktop (ID 6)
(6, 'Rohit Verma', 4, 'Great for Budget Gamers', 'Runs Cyberpunk at 60FPS on high. Easy to upgrade.', TRUE),
(6, 'Pooja Singh', 5, 'Value for Money', 'RGB lights are cool. No issues with Fortnite marathons.', TRUE),
-- Levi's 501 Jeans (ID 7)
(7, 'Mohan Das', 5, 'Timeless Classic', 'Fits like a glove after wash. Durable for daily wear.', TRUE),
(7, 'Riya Kapoor', 4, 'Slightly Tight Waist', 'Stretchy denim is comfy. Pairs well with tees.', TRUE),
(7, 'Sunil Yadav', 3, 'Color Fades Quick', 'Good fit, but dark wash lightens after a few washes.', FALSE),
-- Nike Air Force 1 (ID 8)
(8, 'Tara Devi', 5, 'Street Style Staple', 'Super cushioned. Clean white looks fresh always.', TRUE),
(8, 'Vivek Rao', 4, 'True to Size', 'Breathable leather. Great for casual outings.', TRUE),
-- Adidas Ultraboost (ID 9)
(9, 'Indira Sen', 5, 'Best Running Shoe', 'Boost sole feels like running on clouds. No blisters!', TRUE),
(9, 'Prakash Roy', 2, 'Sole Wears Out Fast', 'Cushioning great initially, but trails eat it up quick.', TRUE),
-- Ray-Ban Wayfarer (ID 10)
(10, 'Geeta Mishra', 5, 'Iconic and Protective', 'Lenses block glare perfectly. Timeless design.', TRUE),
(10, 'Amitabh Bachchan', 4, 'Lightweight Frames', 'Comfortable for all-day wear. Minor scratches easy.', FALSE),
-- Dyson V15 (ID 11)
(11, 'Lata Mangeshkar', 5, 'Game-Changer for Cleaning', 'Laser shows hidden dust! Suction power is insane.', TRUE),
(11, 'Ratan Tata', 3, 'Expensive but Effective', 'Lightweight, but attachments could be sturdier.', TRUE),
-- Instant Pot Duo (ID 12)
(12, 'Kiran Mazumdar', 5, 'Kitchen Revolution', 'Cooks biryani in 30 mins. So many functions!', TRUE),
(12, 'Azim Premji', 4, 'Learning Curve Steep', 'Yogurt mode perfect. Manual could be clearer.', TRUE),
-- Philips Air Fryer (ID 13)
(13, 'Nita Ambani', 5, 'Healthier Frying', 'Crispy fries without oil. App recipes are handy.', TRUE),
(13, 'Mukesh Ambani', 4, 'Large Capacity', 'Fits whole chicken. Cleans easy with dishwasher parts.', TRUE),
-- KitchenAid Mixer (ID 14)
(14, 'Rekha', 5, 'Baking Essential', 'Planetary mixing is flawless. Dough hook saves time.', TRUE),
(14, 'Amitabh', 3, 'Heavy to Move', 'Powerful motor, but weighs a ton on counter.', FALSE),
-- Samsung QLED TV (ID 15)
(15, 'Shah Rukh Khan', 5, 'Cinema at Home', 'Colors pop! Tizen OS has all streaming apps.', TRUE),
(15, 'Deepika Padukone', 4, 'Sound Could Be Better', 'Picture quality 10/10. Pair with soundbar.', TRUE),
-- LG OLED TV (ID 16)
(16, 'Salman Khan', 5, 'Perfect Blacks', 'Gaming mode low lag. WebOS is user-friendly.', TRUE),
(16, 'Katrina Kaif', 2, 'Remote Issues', 'Display amazing, but remote buttons wear out fast.', TRUE),
-- Apple Watch Series 9 (ID 17)
(17, 'Virat Kohli', 5, 'Fitness Tracker Pro', 'ECG feature saved me during workout. Seamless iPhone sync.', TRUE),
(17, 'Anushka Sharma', 4, 'Battery Decent', 'Double-tap gesture cool. Wish for more band options.', TRUE),
-- Fitbit Charge 6 (ID 18)
(18, 'MS Dhoni', 5, 'Accurate Tracking', 'Sleep analysis spot-on. Google integration smooth.', TRUE),
(18, 'Sakshi Dhoni', 3, 'App Glitches', 'Steps count reliable, but notifications lag sometimes.', FALSE),
-- PlayStation 5 (ID 19)
(19, 'Ranbir Kapoor', 5, 'Next-Level Gaming', 'Haptic feedback in controller is immersive. SSD loads fast.', TRUE),
(19, 'Alia Bhatt', 4, 'Stock Shortages', 'Ray tracing graphics wow. Multiplayer fun.', TRUE),
(19, 'Karan Johar', 5, 'Family Entertainment', 'Spider-Man 2 is epic. Backward compatibility great.', TRUE),
-- Nintendo Switch OLED (ID 20)
(20, 'Priyanka Chopra', 5, 'Portable Joy', 'OLED screen vibrant for Zelda. Joy-Cons comfy.', TRUE),
(20, 'Nick Jonas', 4, 'Battery Improved', 'Animal Crossing addictive. Dock stand flimsy.', TRUE),
(20, 'Miley Cyrus', 3, 'Joy-Con Drift Persists', 'Handheld mode perfect, but drift issue after months.', FALSE);

-- SAMPLE DATA: Insert price history for testing price predictions
INSERT INTO price_history (product_id, price, recorded_at) VALUES
(1, 950.00, '2025-08-01 10:00:00'),
(1, 960.00, '2025-08-08 10:00:00'),
(1, 940.00, '2025-08-15 10:00:00'),
(1, 999.00, '2025-09-01 10:00:00'),
(1, 980.00, '2025-09-15 10:00:00'),
(1, 990.00, '2025-10-01 10:00:00'),
(2, 1250.00, '2025-08-01 12:00:00'),
(2, 1299.00, '2025-09-01 12:00:00'),
(2, 1275.00, '2025-10-01 12:00:00');

-- UPDATE PRODUCTS: Calculate average rating and review count
UPDATE products p
SET 
  rating = (
    SELECT AVG(rating)
    FROM reviews
    WHERE product_id = p.id
  ),
  review_count = (
    SELECT COUNT(*)
    FROM reviews
    WHERE product_id = p.id
  );