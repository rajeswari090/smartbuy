<?php
include("db.php");

$res = $conn->query("SELECT * FROM ai_insights ORDER BY last_updated DESC");
$insights = [];
while ($r = $res->fetch_assoc()) $insights[] = $r;

echo json_encode(["success" => true, "insights" => $insights]);
?>
