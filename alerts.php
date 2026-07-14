<?php
include("db.php");

$res = $conn->query("SELECT * FROM alerts ORDER BY id DESC");
$alerts = [];
while ($r = $res->fetch_assoc()) $alerts[] = $r;

echo json_encode(["success" => true, "alerts" => $alerts]);
?>
