(() => {
 const lat=document.querySelector('#address-latitude'),lng=document.querySelector('#address-longitude');
 const status=document.querySelector('#address-location-status'),mapStatus=document.querySelector('#address-map-status');
 const locate=document.querySelector('#address-locate'),clear=document.querySelector('#address-clear-pin'),center=document.querySelector('#address-map-center');
 let map=null,marker=null,circle=null,request=0;
 const valid=(a,b)=>a!==''&&b!==''&&Number.isFinite(Number(a))&&Number.isFinite(Number(b))&&Math.abs(Number(a))<=90&&Math.abs(Number(b))<=180;
 function cancelRequest(){request++;locate.disabled=false;}
 function pin(a,b,message){
  if(!valid(a,b))return;
  lat.value=Number(a).toFixed(7);lng.value=Number(b).toFixed(7);clear.disabled=false;
  if(map){
   if(circle){map.removeLayer(circle);circle=null;}
   if(marker)marker.setLatLng([Number(a),Number(b)]);
   else{
    marker=L.marker([Number(a),Number(b)],{draggable:true,autoPan:true,alt:'Your delivery location'}).addTo(map);
    marker.on('dragstart',cancelRequest);
    marker.on('dragend',()=>{const point=marker.getLatLng();pin(point.lat,point.lng,'Pin moved. Tap Save address to keep this delivery location.');});
   }
  }
  status.textContent=message;
 }
 if(window.L){
  map=L.map('address-map').setView([7.0731,125.6128],13);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'}).addTo(map).on('tileerror',()=>{mapStatus.textContent='Some streets could not load. Check your connection. You can still save your address.';});
  map.on('click',event=>{cancelRequest();pin(event.latlng.lat,event.latlng.lng,'Pin selected. Move it to your home if needed, then tap Save address.');});
  center.addEventListener('click',()=>{cancelRequest();const point=map.getCenter();pin(point.lat,point.lng,'Pin selected at map center. Tap Save address to keep it.');});
 }else{
  document.querySelector('#address-map').hidden=true;center.disabled=true;
  mapStatus.textContent='The map could not load. Use your current location or check your connection and reload the map.';
 }
 if(valid(lat.value,lng.value)){
  pin(lat.value,lng.value,'Your delivery pin is shown. Move it only if you want to change your delivery location.');
  if(map)map.setView([Number(lat.value),Number(lng.value)],17);
 }else{lat.value='';lng.value='';clear.disabled=true;}
 clear.addEventListener('click',()=>{
  cancelRequest();lat.value='';lng.value='';clear.disabled=true;
  if(marker){map.removeLayer(marker);marker=null;}if(circle){map.removeLayer(circle);circle=null;}
  status.textContent='Pin removed. Tap your home or landmark on the map before saving.';
 });
 locate.addEventListener('click',()=>{
  if(!navigator.geolocation||!window.isSecureContext){status.textContent='Your browser cannot get your location here. Tap your home or landmark on the map instead.';return;}
  const current=++request;locate.disabled=true;status.textContent='Finding you… Please allow location access when your browser asks.';
  navigator.geolocation.getCurrentPosition(position=>{
   if(current!==request)return;locate.disabled=false;
   const {latitude,longitude,accuracy}=position.coords;
   pin(latitude,longitude,`Location found (approximately ${Math.round(accuracy)} metres accuracy). Check the pin is on your home, then tap Save address.`);
   if(map){map.setView([latitude,longitude],17);circle=L.circle([latitude,longitude],{radius:accuracy,weight:1,fillOpacity:0.08}).addTo(map);}
  },error=>{
   if(current!==request)return;locate.disabled=false;
   status.textContent=error.code===1?'Location access was not allowed. Tap your home on the map, or enable location permission and try again.':'We could not find your location. Try again or tap your home on the map.';
  },{enableHighAccuracy:true,timeout:15000,maximumAge:0});
 });
 lat.closest('form').addEventListener('submit',event=>{
  if(!valid(lat.value,lng.value)){event.preventDefault();status.textContent='Tap your home or landmark on the map before saving.';status.scrollIntoView({block:'center',behavior:'smooth'});}
 });
})();
