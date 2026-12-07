<?php
require dirname(__DIR__).'/app/bootstrap.php';
$u=require_role('rider');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if(isset($_GET['address_id'])){
 $water=one("SELECT u.name customer_name,w.water_level,w.updated_at FROM addresses a JOIN users u ON u.id=a.customer_id LEFT JOIN customer_water_levels w ON w.customer_id=a.customer_id WHERE a.id=? AND u.role='customer' AND a.latitude IS NOT NULL AND a.longitude IS NOT NULL AND EXISTS (SELECT 1 FROM orders o WHERE o.customer_id=a.customer_id AND o.rider_id=? AND o.status IN ('Assigned','Out for Delivery') AND o.latitude=a.latitude AND o.longitude=a.longitude)",[(int)$_GET['address_id'],$u['id']]);
}else{
 $water=one("SELECT u.name customer_name,w.water_level,w.updated_at FROM orders o JOIN users u ON u.id=o.customer_id LEFT JOIN customer_water_levels w ON w.customer_id=o.customer_id WHERE o.id=? AND o.rider_id=? AND o.status IN ('Assigned','Out for Delivery')",[(int)($_GET['order_id']??0),$u['id']]);
}
if(!$water){http_response_code(404);echo json_encode(['error'=>'This delivery is no longer active or assigned to you.']);exit;}
echo json_encode($water,JSON_THROW_ON_ERROR);
