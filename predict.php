<?php
require 'db.php';
$product_id = intval($_GET['product_id']);

// fetch price history
$result = $conn->query("SELECT new_price, UNIX_TIMESTAMP(changed_at) as time 
                        FROM price_history 
                        WHERE product_id=$product_id ORDER BY changed_at ASC");

$prices=[]; $times=[];
while($row=$result->fetch_assoc()){ 
    $prices[] = floatval($row['new_price']);
    $times[]  = floatval($row['time']);
}

if(count($prices)==0){
    echo json_encode(["error"=>"No price history"]);
    exit;
}

/* --- DTT prediction (simple last diff trend) --- */
$trend = (count($prices)>1) ? 
    $prices[count($prices)-1] + ($prices[count($prices)-1]-$prices[count($prices)-2]) :
    $prices[count($prices)-1];

/* --- Linear Regression --- */
$n=count($prices);
$sum_x=array_sum($times);
$sum_y=array_sum($prices);
$sum_xy=0; $sum_x2=0;
for($i=0;$i<$n;$i++){
    $sum_xy += $times[$i]*$prices[$i];
    $sum_x2 += $times[$i]*$times[$i];
}
$slope = ($n*$sum_xy - $sum_x*$sum_y)/($n*$sum_x2 - $sum_x*$sum_x);
$intercept = ($sum_y - $slope*$sum_x)/$n;
$predicted_price_lr = $slope*time() + $intercept;

echo json_encode([
    "product_id"=>$product_id,
    "predicted_price_dtt"=>round($trend,2),
    "predicted_price_linear_regression"=>round($predicted_price_lr,2)
]);
?>
