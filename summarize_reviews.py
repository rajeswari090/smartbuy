import mysql.connector
from summarizer import Summarizer  # From bert-extractive-summarizer
import sys
import json

# Database connection (match your db.php settings)
db_config = {
    'host': 'localhost',
    'user': 'root',
    'password': '',
    'database': 'smartbuy'
}

def summarize_reviews(product_id):
    try:
        conn = mysql.connector.connect(**db_config)
        cursor = conn.cursor()

        # Fetch all review texts for the product
        cursor.execute("SELECT review_text FROM reviews WHERE product_id = %s", (product_id,))
        reviews = cursor.fetchall()

        if not reviews:
            return {"success": False, "message": "No reviews found"}

        # Combine reviews into one text block for summarization
        full_text = " ".join([review[0] for review in reviews if review[0]])

        # Use BERT for extractive summarization (ratio=0.3 means ~30% of text as summary)
        model = Summarizer()
        summary = model(full_text, ratio=0.3)  # Adjust ratio for shorter/longer summaries

        # Update ai_insights table
        cursor.execute("""
            INSERT INTO ai_insights (product_id, review_summary, last_updated)
            VALUES (%s, %s, NOW())
            ON DUPLICATE KEY UPDATE review_summary = %s, last_updated = NOW()
        """, (product_id, summary, summary))
        conn.commit()

        return {"success": True, "summary": summary}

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
    result = summarize_reviews(product_id)
    print(json.dumps(result))