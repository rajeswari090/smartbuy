
<?php
// db.php
header('Content-Type: application/json; charset=utf-8');
$host = '127.0.0.1';
$port = '3306'; // change if your my.ini uses 3307
$db   = 'smartbuy';
$user = 'root';
$pass = ''; // or your root password

$conn = new mysqli($host, $user, $pass, $db, $port);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>$conn->connect_error]);
    exit;
}
?>