<?php
if(PHP_SAPI!=='cli')exit;
require dirname(__DIR__).'/app/bootstrap.php';require dirname(__DIR__).'/app/actions.php';
$testDb='aquasync_test_'.bin2hex(random_bytes(6));$assertions=0;
function verify(bool $ok,string $message): void {global $assertions;if(!$ok)throw new RuntimeException($message);$assertions++;}
function action(array $u,string $action,array $data=[]): void {$_POST=array_merge(['csrf'=>'test-token','action'=>$action],$data);handle_action($u);}
function rejected(callable $fn,string $message): void {try{$fn();}catch(RuntimeException $e){verify(true,$message);return;}throw new RuntimeException($message);}
$_SESSION=['csrf'=>'test-token'];
try {
 $sql=str_replace('aquasync_db',$testDb,file_get_contents(dirname(__DIR__).'/aquasync_db.sql'));
 foreach(explode(';',$sql) as $statement)if(trim($statement))$db->exec($statement);
 $customer=one('SELECT * FROM users WHERE id=2');$admin=one('SELECT * FROM users WHERE id=1');$rider=one('SELECT * FROM users WHERE id=3');
 verify(password_verify('AquaSync123!',$customer['password']),'Seed password');verify(prediction(2)['days']===4.0,'Refill interval');verify(abs(haversine(0,0,0,1)-111.195)<0.1,'Haversine');
 verify(one('SELECT * FROM customer_water_levels WHERE customer_id=2')===null,'Water level initially unreported');
 action($customer,'water_level',['water_level'=>'0','id'=>1,'customer_id'=>1]);
 verify((int)one('SELECT water_level FROM customer_water_levels WHERE customer_id=2')['water_level']===0,'Empty container saved for authenticated resident');
 verify(one('SELECT * FROM customer_water_levels WHERE customer_id=1')===null,'Cannot update another account water level');
 action($customer,'water_level',['water_level'=>'100']);
 verify((int)one('SELECT water_level FROM customer_water_levels WHERE customer_id=2')['water_level']===100,'Water level updated to full');
 foreach(['-1','101','25.5','bad',''] as $invalid)rejected(fn()=>action($customer,'water_level',['water_level'=>$invalid]),'Invalid water level rejected');
 rejected(fn()=>action($rider,'water_level',['water_level'=>'25']),'Rider cannot change resident water level');
 rejected(fn()=>action($admin,'water_level',['water_level'=>'25']),'Admin cannot change resident water level');
 action($customer,'order',['product_id'=>1,'quantity'=>3,'address_id'=>1,'scheduled_at'=>date('Y-m-d\T10:00',strtotime('+2 days')),'payment_method'=>'GCash']);$id=(int)$_SESSION['new_order'];$order=one('SELECT * FROM orders WHERE id=?',[$id]);verify((float)$order['total']===120.0,'Server pricing');verify((bool)preg_match('/^AQ-\d{8}-\d{4,}$/',$order['order_number']),'Order number');
 rejected(fn()=>action($customer,'assign',['id'=>$id,'rider_id'=>3]),'Customer assignment denied');rejected(fn()=>action($rider,'status',['id'=>$id,'status'=>'Delivered']),'Unassigned rider denied');
 $db->beginTransaction();rejected(fn()=>create_order(1,1,2,1,date('Y-m-d H:i',strtotime('+1 day')),'COD'),'Address ownership');$db->rollBack();
 action($customer,'reference',['id'=>$id,'reference'=>'TEST-GCASH-123']);verify(one('SELECT payment_reference FROM payments WHERE order_id=?',[$id])['payment_reference']==='TEST-GCASH-123','Reference');
 action($admin,'schedule',['id'=>$id,'scheduled_at'=>date('Y-m-d\T11:00',strtotime('+2 days'))]);verify(date('H:i',strtotime(one('SELECT scheduled_at FROM orders WHERE id=?',[$id])['scheduled_at']))==='11:00','Admin delivery scheduling');
 action($admin,'status',['id'=>$id,'status'=>'Confirmed']);action($admin,'status',['id'=>$id,'status'=>'Preparing']);action($admin,'assign',['id'=>$id,'rider_id'=>3]);
 action($customer,'water_level',['water_level'=>'25']);
 $u=$rider;ob_start();require dirname(__DIR__).'/app/rider-map.php';$mapHtml=ob_get_clean();
 preg_match('~<script type="application/json" id="map-deliveries">(.*?)</script>~s',$mapHtml,$mapMatch);
 $mapped=json_decode($mapMatch[1],true,512,JSON_THROW_ON_ERROR);
 verify(count($mapped)===1 && (int)$mapped[0]['id']===$id && (int)$mapped[0]['water_level']===25 && !empty($mapped[0]['water_updated_at']),'Assigned active resident water level included in rider map');
 rejected(fn()=>action($rider,'status',['id'=>$id,'status'=>'Out for Delivery']),'Pickup required');action($rider,'status',['id'=>$id,'status'=>'Picked Up']);action($rider,'location',['latitude'=>7.05,'longitude'=>125.6]);action($rider,'status',['id'=>$id,'status'=>'Out for Delivery']);action($rider,'status',['id'=>$id,'status'=>'Delivered']);
 verify(one('SELECT status FROM orders WHERE id=?',[$id])['status']==='Delivered','Delivery completed');action($admin,'payment',['id'=>$id,'payment_status'=>'Paid']);verify(one('SELECT payment_status FROM payments WHERE order_id=?',[$id])['payment_status']==='Paid','Payment verification');
 action($customer,'feedback',['id'=>$id,'rating'=>5,'comment'=>'Great service']);verify((int)one('SELECT rating FROM feedback WHERE order_id=?',[$id])['rating']===5,'Feedback saved');
 $days=[2,5];$start=date('Y-m-d');action($customer,'subscription',['product_id'=>1,'address_id'=>1,'quantity'=>2,'days'=>$days,'start_date'=>$start,'preferred_time'=>'09:00','payment_method'=>'COD']);$sub=one('SELECT * FROM subscriptions ORDER BY id DESC LIMIT 1');verify(in_array((int)date('N',strtotime($sub['next_delivery_date'])),$days,true),'Subscription weekdays');action($customer,'subscription_status',['id'=>$sub['id'],'status'=>'Paused']);action($customer,'subscription_status',['id'=>$sub['id'],'status'=>'Active']);action($customer,'subscription_status',['id'=>$sub['id'],'status'=>'Cancelled']);rejected(fn()=>action($customer,'subscription_status',['id'=>$sub['id'],'status'=>'Active']),'Cancelled schedule cannot resume');
 action($customer,'address',['address'=>'Integration address','barangay'=>'Matina','latitude'=>'7.1','longitude'=>'125.5']);$aid=(int)one('SELECT MAX(id) id FROM addresses')['id'];action($customer,'address',['id'=>$aid,'address'=>'Updated address','barangay'=>'Bucana','latitude'=>'','longitude'=>'']);verify(one('SELECT address FROM addresses WHERE id=?',[$aid])['address']==='Updated address','Address update');action($customer,'address_delete',['id'=>$aid]);verify(one('SELECT id FROM addresses WHERE id=?',[$aid])===null,'Address deletion');
 action($customer,'subscription',['product_id'=>1,'address_id'=>1,'quantity'=>2,'days'=>[(int)date('N')],'start_date'=>date('Y-m-d'),'preferred_time'=>'09:00','payment_method'=>'COD']);$due=(int)one('SELECT MAX(id) id FROM subscriptions')['id'];
 // New records must preserve both checked and unchecked availability.
 foreach([0,1] as $active){
  $checkbox=$active?['active'=>'on']:[];
  action($admin,'product',array_merge(['name'=>'Availability test '.$active,'price'=>35],$checkbox));
  $pid=(int)one('SELECT id FROM products WHERE name=?',['Availability test '.$active])['id'];
  verify((int)one('SELECT active FROM products WHERE id=?',[$pid])['active']===$active,'New product availability');
  if(!$active) rejected(fn()=>action($customer,'order',['product_id'=>$pid,'quantity'=>1,'address_id'=>1,'scheduled_at'=>date('Y-m-d\T10:00',strtotime('+2 days')),'payment_method'=>'COD']),'Inactive product cannot be ordered');
  action($admin,'area',array_merge(['barangay'=>'Availability area '.$active,'fee'=>10],$checkbox));
  $areaId=(int)one('SELECT id FROM delivery_areas WHERE barangay=?',['Availability area '.$active])['id'];
  verify((int)one('SELECT active FROM delivery_areas WHERE id=?',[$areaId])['active']===$active,'New area availability');
  if(!$active) rejected(fn()=>action($customer,'address',['address'=>'Test address','barangay'=>'Availability area 0']),'Inactive area cannot be selected');
 }
 // Residents can save a map location without typing an address.
 action($customer,'address',['pin_address'=>'1','barangay'=>'Bucana','latitude'=>'7.0612345','longitude'=>'125.6012345']);
 $pinOnly=one('SELECT * FROM addresses ORDER BY id DESC LIMIT 1');
 verify(str_starts_with($pinOnly['address'],'Pinned delivery location') && (float)$pinOnly['latitude']===7.0612345,'Map-only address saves without typed text');
 $residentPins=resident_map_locations();
 verify(count(array_filter($residentPins,fn($pin)=>(int)$pin['id']===(int)$pinOnly['id']))===1,'Saved resident pin visible before delivery assignment');
 $directions=map_directions_url($pinOnly);parse_str(parse_url($directions,PHP_URL_QUERY),$directionParams);
 verify($directionParams['destination']===$pinOnly['latitude'].','.$pinOnly['longitude'] && $directionParams['dir_action']==='navigate','Directions target exact resident pin');
 rejected(fn()=>action($customer,'address',['pin_address'=>'1','barangay'=>'Bucana','latitude'=>'','longitude'=>'']),'Map-only address requires pin');
 rejected(fn()=>action($customer,'address',['pin_address'=>'1','barangay'=>'Unavailable area','latitude'=>'7.1','longitude'=>'125.6']),'Map-only address requires supported area');
 action($customer,'address',['id'=>$pinOnly['id'],'pin_address'=>'1','barangay'=>'Matina','latitude'=>'7.2','longitude'=>'125.5']);
 verify((float)one('SELECT latitude FROM addresses WHERE id=?',[$pinOnly['id']])['latitude']===7.2,'Resident can move and save existing pin without typing');
 $updatedPins=array_values(array_filter(resident_map_locations(),fn($pin)=>(int)$pin['id']===(int)$pinOnly['id']));
 verify((float)$updatedPins[0]['latitude']===7.2,'Rider resident layer reflects edited saved pin');
 // Resident delivery pins must flow into both new and recurring orders.
 action($customer,'address',['id'=>1,'address'=>'24 Riverside Street','barangay'=>'Bucana','latitude'=>'7.0612345','longitude'=>'125.6012345']);
 $savedPin=one('SELECT latitude,longitude FROM addresses WHERE id=1');
 verify(abs((float)$savedPin['latitude']-7.0612345)<0.0000001 && abs((float)$savedPin['longitude']-125.6012345)<0.0000001,'Resident delivery pin saved');
 // Renames keep saved addresses and recurring deliveries connected.
 action($admin,'area',['id'=>1,'barangay'=>'Bucana Renamed','fee'=>20,'active'=>'on']);
 verify(one('SELECT barangay FROM addresses WHERE id=1')['barangay']==='Bucana Renamed','Area rename updates saved addresses');
 verify(one('SELECT barangay FROM orders WHERE id=1')['barangay']==='Bucana','Area rename preserves historical orders');
 rejected(fn()=>action($admin,'area',['id'=>1,'barangay'=>'Matina','fee'=>99,'active'=>'on']),'Duplicate area rename rejected');
 verify(one('SELECT barangay FROM addresses WHERE id=1')['barangay']==='Bucana Renamed' && (float)one('SELECT fee FROM delivery_areas WHERE id=1')['fee']===20.0,'Failed rename leaves area and address unchanged');
 action($customer,'order',['product_id'=>1,'quantity'=>2,'address_id'=>1,'scheduled_at'=>date('Y-m-d\T10:00',strtotime('+2 days')),'payment_method'=>'COD']);
 $renamedOrder=one('SELECT barangay,total,latitude,longitude FROM orders WHERE id=?',[$_SESSION['new_order']]);
 verify($renamedOrder['latitude']===$savedPin['latitude'] && $renamedOrder['longitude']===$savedPin['longitude'],'New order carries resident pin for rider map');
 verify($renamedOrder['barangay']==='Bucana Renamed' && (float)$renamedOrder['total']===90.0,'Ordering after rename uses current area and fee');
 putenv('DB_NAME='.$testDb);
 for($run=0;$run<2;$run++){$process=proc_open([PHP_BINARY,dirname(__DIR__).'/cron/schedules.php'],[1=>['pipe','w'],2=>['pipe','w']],$pipes);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);verify(proc_close($process)===0,'Scheduler failed: '.$out.$err);}
 verify((int)one('SELECT COUNT(*) n FROM orders WHERE subscription_id=?',[$due])['n']===1,'Scheduler idempotency');putenv('DB_NAME');
 $recurringOrder=one('SELECT barangay,total,latitude,longitude FROM orders WHERE subscription_id=?',[$due]);
 verify($recurringOrder['latitude']===$savedPin['latitude'] && $recurringOrder['longitude']===$savedPin['longitude'],'Recurring order carries resident pin for rider map');
 verify($recurringOrder['barangay']==='Bucana Renamed' && (float)$recurringOrder['total']===90.0,'Recurring delivery after area rename');
 verify((int)one('SELECT COUNT(*) n FROM notifications WHERE user_id=2')['n']>=5,'Status notifications');action($customer,'read');verify((int)one('SELECT COUNT(*) n FROM notifications WHERE user_id=2 AND read_at IS NULL')['n']===0,'Mark notifications read');
 echo "PASS: $assertions integration assertions. Isolated test data removed.\n";
}finally{if($db->inTransaction())$db->rollBack();$db->exec('USE aquasync_db');$db->exec('DROP DATABASE `'.$testDb.'`');}
