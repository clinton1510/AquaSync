<?php
// Included only from the authenticated rider portal.
if(!isset($u) || $u['role']!=='rider'){http_response_code(403);exit;}
require_once __DIR__.'/map-data.php';
$residents=resident_map_locations();
$deliveries=rows("SELECT o.id,o.order_number,o.address,o.barangay,o.latitude,o.longitude,o.status,u.name customer_name,w.water_level,w.updated_at water_updated_at FROM orders o JOIN users u ON u.id=o.customer_id LEFT JOIN customer_water_levels w ON w.customer_id=o.customer_id WHERE o.rider_id=? AND o.status IN ('Assigned','Out for Delivery') ORDER BY o.scheduled_at",[$u['id']]);
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<h1 class="h3 fw-bold mb-3">Maps</h1>
<p class="muted">Blue pins show assigned deliveries. Green pins show residents' saved locations. Tap a pin for water level and directions. Directions draws a road route here from your current location.</p>
<p class="muted">Explore the streets and your assigned deliveries. Start live location to see yourself move and share your position during active deliveries while this page is open.</p>
<div class="d-flex flex-wrap gap-2 mb-3">
 <button type="button" class="btn btn-primary" id="map-start">Start live location</button>
 <button type="button" class="btn btn-outline-info" id="map-stop" disabled>Stop live location</button>
 <button type="button" class="btn btn-outline-info" id="map-fit">Show all locations</button>
 <a class="btn btn-outline-info" href="?page=maps">Refresh locations</a>
</div>
<p id="map-status" role="status" aria-live="polite">Map starts in Davao City. Live location needs permission and HTTPS or localhost.</p>
<p id="map-save-status" class="small muted" role="status"></p>
<p id="map-tile-status" class="small text-danger" role="status"></p>
<div class="card"><div class="card-body">
 <h2 class="h5">Directions</h2>
 <p id="route-status" role="status" aria-live="polite">Select Directions on a resident or delivery pin.</p>
 <div class="d-flex flex-wrap gap-2">
  <button type="button" class="btn btn-outline-info" id="route-refresh" disabled>Update route from my location</button>
  <button type="button" class="btn btn-outline-info" id="route-origin">Choose starting point on map</button>
  <button type="button" class="btn btn-outline-info" id="route-clear">Clear route</button>
 </div>
 <p class="small muted mt-2">Road route estimate without live traffic. Your blue accuracy circle shows GPS uncertainty. The route may end on a nearby road; check the resident's pin for the final doorstep. Routing by OSRM.</p>
 <details><summary>Route steps</summary><ol id="route-steps" class="mt-2"></ol></details>
</div></div>
<div id="rider-map" aria-label="Street map of your delivery area" style="height:60vh;min-height:350px;max-height:750px;isolation:isolate;border-radius:16px;margin-bottom:24px"></div>
<h2 class="h5">Your active deliveries</h2>
<?php if(!$deliveries): ?><p class="muted">No active deliveries. You can still explore the map and view your current location.</p><?php endif; ?>
<?php foreach($deliveries as $delivery): ?>
<div class="card"><div class="card-body">
 <strong><?=e($delivery['order_number'])?></strong> <span class="badge"><?=e($delivery['status'])?></span>
 <p class="mt-2"><?=e($delivery['address'])?>, <?=e($delivery['barangay'])?></p>
 <p><strong><?=e($delivery['customer_name'])?></strong><br>Container: <?=$delivery['water_level']===null?'Not reported':e($delivery['water_level']).'% remaining'?><?php if($delivery['water_updated_at']): ?><br><span class="small muted">Resident updated <?=e($delivery['water_updated_at'])?></span><?php endif; ?></p>
 <?php if($delivery['latitude']!==null && $delivery['longitude']!==null): ?>
 <button type="button" class="btn btn-outline-info" data-map-order="<?=(int)$delivery['id']?>">Show on map</button>
 <?php else: ?><p class="small muted">No pin on this order. Use the resident location below if it is the correct delivery destination.</p><?php endif; ?>
 <a class="btn btn-outline-info" href="?page=detail&amp;id=<?=(int)$delivery['id']?>">Delivery details</a>
 <?php if($delivery['latitude']!==null && $delivery['longitude']!==null): ?><button type="button" class="btn btn-primary" data-route-order="<?=(int)$delivery['id']?>">Directions</button><?php endif; ?>
</div></div>
<?php endforeach; ?>
<h2 class="h5">Resident locations</h2>
<p class="small muted">Saved locations are not delivery assignments. Residents may have more than one address. Refresh locations after a resident saves or changes a pin.</p>
<?php if(!$residents): ?><p class="muted">No residents have saved a map pin yet. In the resident portal, choose Addresses, tap a location, select a barangay and press Save address.</p><?php endif; ?>
<?php foreach($residents as $resident): ?>
<div class="card"><div class="card-body">
 <h3 class="h6"><?=e($resident['customer_name'])?></h3>
 <p><?=e($resident['address'])?>, <?=e($resident['barangay'])?></p>
 <p>Water level: <?=$resident['water_level']===null?'Not reported':e($resident['water_level']).'% remaining'?></p>
 <button type="button" class="btn btn-outline-info" data-map-resident="<?=(int)$resident['id']?>">Show resident</button>
 <button type="button" class="btn btn-primary" data-route-resident="<?=(int)$resident['id']?>">Directions</button>
</div></div>
<?php endforeach; ?>
<script type="application/json" id="map-residents"><?=json_encode($residents,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)?></script>
<script type="application/json" id="map-deliveries"><?=json_encode($deliveries,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)?></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?=url('assets/map-routing.js')?>"></script><script src="<?=url('assets/rider-map.js')?>"></script>
