// On-demand road directions; no automatic routing requests on GPS movement.
window.createMapRouting = function(map) {
 const status=document.querySelector('#route-status'),steps=document.querySelector('#route-steps'),refresh=document.querySelector('#route-refresh');
 let destination=null,manualOrigin=null,originMarker=null,routeLayer=null,controller=null,revision=0,choosing=false;
 function reset(){revision++;if(controller)controller.abort();controller=null;if(routeLayer)map.removeLayer(routeLayer);routeLayer=null;steps.replaceChildren();}
 function distance(m){return m>=1000?`${(m/1000).toFixed(1)} km`:`${Math.round(m)} m`;}
 async function draw(origin,version){
  if(version!==revision)return;
  controller=new AbortController();const activeController=controller;const timeout=setTimeout(()=>activeController.abort(),15000);
  status.textContent='Finding a road route…';
  const coordinates=`${origin.lng},${origin.lat};${destination.longitude},${destination.latitude}`;
  try{
   const response=await fetch(`https://router.project-osrm.org/route/v1/driving/${coordinates}?overview=full&geometries=geojson&steps=true`,{signal:controller.signal});
   if(!response.ok)throw new Error('unavailable');
   const data=await response.json();if(version!==revision)return;
   const route=data.routes?.[0];if(data.code!=='Ok'||!route?.geometry?.coordinates?.length)throw new Error('no route');
   routeLayer=L.geoJSON(route.geometry,{style:{color:'#7c3aed',weight:6,opacity:0.85}}).addTo(map);
   map.fitBounds(routeLayer.getBounds().extend([Number(destination.latitude),Number(destination.longitude)]),{padding:[35,35]});
   status.textContent=`Route to ${destination.customer_name}: ${distance(route.distance)}, about ${Math.max(1,Math.round(route.duration/60))} minutes. ${manualOrigin?'From your selected starting point.':'From your current location.'} Use Update route as you move.`;
   for(const leg of route.legs??[])for(const step of leg.steps??[]){
    const item=document.createElement('li');const maneuver=step.maneuver??{};
    item.textContent=`${maneuver.type==='arrive'?'Arrive near the destination':[maneuver.type?.replaceAll('_',' '),maneuver.modifier,step.name?`on ${step.name}`:''].filter(Boolean).join(' ')} (${distance(step.distance)}).`;steps.append(item);
   }
  }catch(error){if(version===revision)status.textContent='Could not load a road route. Check your connection and try Update route, or choose a nearby road as your starting point.';}
  finally{clearTimeout(timeout);}
 }
 function calculate(){
  reset();if(!destination)return;const version=revision;
  if(manualOrigin){draw(manualOrigin,version);return;}
  if(!window.isSecureContext||!navigator.geolocation){status.textContent='Location is unavailable here. Choose your starting point on the map to get directions.';return;}
  status.textContent='Getting your location for directions. Allow location access when asked.';
  navigator.geolocation.getCurrentPosition(p=>draw({lat:p.coords.latitude,lng:p.coords.longitude},version),()=>{if(version===revision)status.textContent='Could not get your location. Allow location access or choose your starting point on the map.';},{enableHighAccuracy:true,maximumAge:5000,timeout:15000});
 }
 document.querySelector('#route-origin').addEventListener('click',()=>{reset();choosing=true;status.textContent='Tap the road where you are starting on the map.';document.querySelector('#rider-map').scrollIntoView({behavior:'smooth',block:'center'});});
 map.on('click',event=>{if(!choosing)return;choosing=false;manualOrigin=event.latlng;if(originMarker)map.removeLayer(originMarker);originMarker=L.marker(manualOrigin).addTo(map).bindPopup('Selected starting point');if(destination)calculate();else status.textContent='Starting point selected. Now choose Directions for a resident or delivery.';});
 refresh.addEventListener('click',()=>{choosing=false;manualOrigin=null;if(originMarker){map.removeLayer(originMarker);originMarker=null;}calculate();});
 document.querySelector('#route-clear').addEventListener('click',()=>{reset();destination=null;manualOrigin=null;choosing=false;if(originMarker){map.removeLayer(originMarker);originMarker=null;}refresh.disabled=true;status.textContent='Route cleared. Select Directions on a resident or delivery pin.';});
 window.addEventListener('pagehide',reset);
 return {select(location){destination=location;choosing=false;refresh.disabled=false;map.closePopup();document.querySelector('#rider-map').scrollIntoView({behavior:'smooth',block:'center'});calculate();}};
};
