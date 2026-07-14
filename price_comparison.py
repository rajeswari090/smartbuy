import mysql.connector
import requests
from bs4 import BeautifulSoup
import sys
import json
import time
import re

# Database connection
db_config = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'smartbuy'
}

def get_price_from_flipkart(product_name):
    headers = {
        'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
    }
    search_query = product_name.replace(' ', '%20')
    url = f"https://www.flipkart.com/search?q={search_query}"
    
    try:
        resp = requests.get(url, headers=headers)
        if resp.status_code != 200:
            print(f"Failed to access Flipkart: {resp.status_code}", file=sys.stderr)
            return "Unavailable"
        
        soup = BeautifulSoup(resp.text, 'html.parser')
        with open('flipkart_debug.html', 'w', encoding='utf-8') as f:
            f.write(resp.text)

        # Target product tile prices first
        price_selectors = [
            'div._4rR01T',    # Main price
            'div._3I9_wc',    # Final price after discount
            'div._30jeq3',    # Legacy
            'div._25b18c',    # Legacy
            'span._25_b8b'    # Strike-through
        ]
        
        price = "Unavailable"
        for selector in price_selectors:
            tags = soup.find_all(selector)  # Get all matches in product tiles
            for tag in tags:
                price_text = tag.get_text(strip=True)
                if '₹' in price_text and re.match(r'₹[\d,]+', price_text):
                    price = price_text.replace('₹', '').replace(',', '')
                    print(f"Extracted Flipkart price from {selector}: {price}", file=sys.stderr)
                    if int(price) > 10000:  # Reasonable threshold for phones
                        return price  # Return first high-value price
        
        # Regex fallback: Sort and take highest plausible price
        page_text = soup.get_text()
        matches = re.findall(r'₹([\d,]+)', page_text)
        print(f"Regex matches: {matches}", file=sys.stderr)
        if matches:
            # Filter and sort plausible prices (e.g., > ₹10,000)
            valid_prices = [int(m.replace(',', '')) for m in matches if int(m.replace(',', '')) > 10000]
            price = str(max(valid_prices)) if valid_prices else "Unavailable"
            print(f"Regex fallback price (max): {price}", file=sys.stderr)

        return price
    except Exception as e:
        print(f"Flipkart scrape error: {e}", file=sys.stderr)
        return "Unavailable"

def get_price_comparison(product_id):
    try:
        conn = mysql.connector.connect(**db_config)
        cursor = conn.cursor()

        cursor.execute("SELECT name FROM products WHERE id = %s", (product_id,))
        product = cursor.fetchone()
        if not product:
            return {"success": False, "message": "Product not found"}
        product_name = product[0].replace(' ', '+')

        headers = {
            'User-Agent': 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
        }

        # Amazon scrape
        amazon_url = f"https://www.amazon.in/s?k={product_name}"
        amazon_resp = requests.get(amazon_url, headers=headers)
        amazon_price = "Unavailable"
        if amazon_resp.status_code == 200:
            amazon_soup = BeautifulSoup(amazon_resp.text, 'html.parser')
            amazon_price_tag = amazon_soup.find('span', {'class': 'a-price-whole'})
            amazon_price = amazon_price_tag.text.strip().replace(',', '') if amazon_price_tag else "Unavailable"

        time.sleep(2)

        # Flipkart with updated function
        flipkart_price = get_price_from_flipkart(product[0])

        # Update DB
        cursor.execute("""
            INSERT INTO ai_insights (product_id, amazon_price, flipkart_price, last_updated)
            VALUES (%s, %s, %s, NOW())
            ON DUPLICATE KEY UPDATE amazon_price = %s, flipkart_price = %s, last_updated = NOW()
        """, (product_id, amazon_price, flipkart_price, amazon_price, flipkart_price))
        conn.commit()

        return {"success": True, "amazon_price": amazon_price, "flipkart_price": flipkart_price}

    except Exception as e:
        return {"success": False, "message": str(e)}
    finally:
        cursor.close()
        conn.close()

if __name__ == "__main__":
    if len(sys.argv) < 2:
        print(json.dumps({"success": False, "message": "Product ID required"}))
        sys.exit(1)

    product_id = int(sys.argv[1])
    result = get_price_comparison(product_id)
    print(json.dumps(result))