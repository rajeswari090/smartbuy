<?php
include("db.php");

$sql = "SELECT * FROM offers ORDER BY id DESC";
$res = $conn->query($sql);

$offers = [];
while ($r = $res->fetch_assoc()) $offers[] = $r;

echo json_encode(["success" => true, "offers" => $offers]);
?>
