<?php
if(!isset($u) || $u['role']!=='customer'){http_response_code(403);exit;}
$pinLat=$edit['latitude']??'';
$pinLng=$edit['longitude']??'';
if($error && ($_POST['action']??'')==='address'){
 $pinLat=is_scalar($_POST['latitude']??null)?$_POST['latitude']:'';
 $pinLng=is_scalar($_POST['longitude']??null)?$_POST['longitude']:'';
}
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<div class="mb-3">
 <h4 class="h6">Help your rider find your home</h4>
 <p class="small muted">At home? Tap Use my current location, then allow location access. You can also tap the map or drag the pin to your doorstep.</p>
 <input type="hidden" name="latitude" id="address-latitude" value="<?=e($pinLat)?>">
 <input type="hidden" name="longitude" id="address-longitude" value="<?=e($pinLng)?>">
 <div class="d-flex flex-wrap gap-2 mb-2">
  <button class="btn btn-outline-info" type="button" id="address-locate">Use my current location</button>
  <button class="btn btn-outline-info" type="button" id="address-clear-pin">Remove pin</button>
 </div>
 <p id="address-location-status" class="small" role="status" aria-live="polite">Tap your home or a landmark on the map, then tap Save address. No typing needed.</p>
 <p id="address-map-status" class="small muted" role="status"></p>
 <div id="address-map" aria-label="Choose your delivery location" style="height:320px;isolation:isolate;border-radius:12px;margin-bottom:12px"></div>
 <button class="btn btn-outline-info btn-sm mb-2" type="button" id="address-map-center">Place pin at map center</button>
 <p class="small muted">Check that the pin is on your home, choose your barangay above, then tap Save address. Your pin will be used for future orders so your assigned rider can find you.</p>
 <noscript><p>Enable JavaScript to choose your delivery location on the map.</p></noscript>
</div>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="<?=url('assets/address-map.js')?>"></script>
