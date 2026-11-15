(() => {
 const status=document.querySelector('#map-status');
 const start=document.querySelector('#map-start'),stop=document.querySelector('#map-stop');
 if(!window.L){status.textContent='The map could not load. Check your internet connection and refresh.';start.disabled=true;document.querySelector('#map-fit').disabled=true;document.querySelectorAll('[data-route-order],[data-route-resident],#route-origin,#route-clear').forEach(button=>button.disabled=true);return;}
 const map=L.map('rider-map').setView([7.0731,125.6128],13);
 const tiles=L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'}).addTo(map);
 tiles.on('tileerror',()=>{document.querySelector('#map-tile-status').textContent='Some map tiles could not load. Check your internet connection or refresh the page.';});
 const deliveries=JSON.parse(document.querySelector('#map-deliveries').textContent);
 const residents=JSON.parse(document.querySelector('#map-residents').textContent);
 const routing=createMapRouting(map);
 document.querySelectorAll('[data-route-order],[data-route-resident]').forEach(button=>button.addEventListener('click',()=>{
  const resident=button.dataset.routeResident!==undefined;
  const location=(resident?residents:deliveries).find(item=>String(item.id)===(resident?button.dataset.routeResident:button.dataset.routeOrder));
  if(location)routing.select(location);
 }));
 const deliveryLayer=L.layerGroup().addTo(map),residentLayer=L.layerGroup().addTo(map);
 L.control.layers(null,{'Assigned deliveries':deliveryLayer,'Resident locations':residentLayer}).addTo(map);
 const directions=order=>{
  const a=document.createElement('button');a.type='button';a.textContent='Directions';a.addEventListener('click',()=>routing.select(order));
  a.className='d-block mt-2';return a;
 };
 const markers=new Map(),bounds=[];
 [...deliveries.map(order=>({...order,kind:'order'})),...residents.map(order=>({...order,kind:'resident'}))].forEach(order=>{
  if(order.latitude===null||order.longitude===null)return;
  const point=[Number(order.latitude),Number(order.longitude)];
  if(!point.every(Number.isFinite)||Math.abs(point[0])>90||Math.abs(point[1])>180)return;
  const popup=document.createElement('div');
  const isResident=order.kind==='resident';
  const title=document.createElement('strong');title.textContent=isResident?'Saved resident location':order.order_number;
  const address=document.createElement('p');address.textContent=`${order.address}, ${order.barangay}`;
  const link=document.createElement('a');link.href=`?page=detail&id=${Number(order.id)}`;link.textContent='Delivery details';
  const resident=document.createElement('p');resident.textContent=order.customer_name;
  const water=document.createElement('p');
  const waterText=(level,updated)=>level===null?'Container water level: not reported.':`Container: ${level}% remaining. Resident updated: ${updated}.`;
  water.textContent=waterText(order.water_level,order.water_updated_at);
  popup.append(title,resident,address,water);
  if(!isResident)popup.append(link);
  popup.append(directions(order));
  const marker=(isResident?L.circleMarker(point,{radius:10,color:'#116b45',fillColor:'#22bb77',fillOpacity:0.9}):L.marker(point)).addTo(isResident?residentLayer:deliveryLayer).bindPopup(popup);
  marker.on('popupopen',async()=>{
   water.textContent='Loading latest water level…';
   try{
    const response=await fetch(`water-level.php?${isResident?'address_id':'order_id'}=${Number(order.id)}`,{cache:'no-store',signal:AbortSignal.timeout(10000)});
    if(response.redirected||!response.ok)throw new Error('unavailable');
    const latest=await response.json();water.textContent=waterText(latest.water_level,latest.updated_at);
   }catch{water.textContent='Latest water level unavailable. Refresh deliveries or sign in again.';}
  });
  markers.set(`${order.kind}-${order.id}`,marker);bounds.push(point);
 });
 function fit(){if(bounds.length)map.fitBounds(bounds,{padding:[35,35],maxZoom:16});else if(positionMarker)map.setView(positionMarker.getLatLng(),16);else map.setView([7.0731,125.6128],13);}
 let watch=null,positionMarker=null,accuracyCircle=null,firstFix=true,lastSave=0,saving=false;
 fit();document.querySelector('#map-fit').addEventListener('click',fit);
 document.querySelectorAll('[data-map-order],[data-map-resident]').forEach(button=>button.addEventListener('click',()=>{const resident=button.dataset.mapResident!==undefined;const marker=markers.get(resident?`resident-${button.dataset.mapResident}`:`order-${button.dataset.mapOrder}`);if(marker){map.addLayer(resident?residentLayer:deliveryLayer);map.setView(marker.getLatLng(),17);marker.openPopup();document.querySelector('#rider-map').scrollIntoView({behavior:'smooth',block:'center'});}}));
 async function save(position){
  if(!deliveries.length||saving||Date.now()-lastSave<15000)return;
  saving=true;lastSave=Date.now();
  const form=new FormData();form.append('csrf',document.querySelector('input[name="csrf"]').value);form.append('action','location');form.append('latitude',position.coords.latitude);form.append('longitude',position.coords.longitude);
  const saved=document.querySelector('#map-save-status');
  try{const response=await fetch('?page=maps',{method:'POST',body:form,headers:{'X-Requested-With':'fetch'},signal:AbortSignal.timeout(10000)});if(response.redirected)throw new Error('session');const message=await response.text();saved.textContent=response.ok?`Location shared at ${new Date().toLocaleTimeString()}.`:message;}
  catch{saved.textContent='Location is visible on your map but could not be shared. Check your connection or sign in again.';}
  finally{saving=false;}
 }
 function end(){if(watch!==null)navigator.geolocation.clearWatch(watch);watch=null;start.disabled=false;stop.disabled=true;}
 start.addEventListener('click',()=>{
  if(!navigator.geolocation||!window.isSecureContext){status.textContent='Live location requires HTTPS or localhost and a browser with location support. You can still browse the map.';return;}
  start.disabled=true;stop.disabled=false;firstFix=true;status.textContent='Waiting for your location. Allow location access when asked.';
  watch=navigator.geolocation.watchPosition(position=>{
   const point=[position.coords.latitude,position.coords.longitude];
   if(!positionMarker){positionMarker=L.circleMarker(point,{radius:9,color:'#fff',weight:3,fillColor:'#087ff5',fillOpacity:1}).addTo(map).bindPopup('Your current location');accuracyCircle=L.circle(point,{radius:position.coords.accuracy,color:'#087ff5',weight:1,fillOpacity:0.08}).addTo(map);}
   else{positionMarker.setLatLng(point);accuracyCircle.setLatLng(point).setRadius(position.coords.accuracy);}
   if(firstFix){map.setView(point,16);firstFix=false;}
   status.textContent=`Location updated at ${new Date(position.timestamp).toLocaleTimeString()}. Approximate accuracy: ${Math.round(position.coords.accuracy)} metres. Blue circle shows your location uncertainty.`;
   save(position);
  },error=>{status.textContent=error.code===1?'Location permission was denied. Enable it in your browser, then try again.':error.code===3?'Location request timed out. Waiting for a GPS signal…':'Location is unavailable. Waiting for a GPS signal…';if(error.code===1)end();},{enableHighAccuracy:true,maximumAge:5000,timeout:15000});
 });
 stop.addEventListener('click',()=>{end();status.textContent='Live location stopped. The blue marker shows your last position.';});
 window.addEventListener('pagehide',end);
})();
