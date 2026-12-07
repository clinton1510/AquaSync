<?php
function resident_map_locations(int $riderId): array {
 return rows("SELECT a.id,a.address,a.barangay,a.latitude,a.longitude,u.name customer_name,w.water_level,w.updated_at water_updated_at FROM addresses a JOIN users u ON u.id=a.customer_id LEFT JOIN customer_water_levels w ON w.customer_id=a.customer_id WHERE u.role='customer' AND a.latitude IS NOT NULL AND a.longitude IS NOT NULL AND EXISTS (SELECT 1 FROM orders o WHERE o.customer_id=a.customer_id AND o.rider_id=? AND o.status IN ('Assigned','Out for Delivery') AND o.latitude=a.latitude AND o.longitude=a.longitude) ORDER BY u.name,a.id",[$riderId]);
}
function map_directions_url(array $location): string {
 $destination=$location['latitude']!==null && $location['longitude']!==null?$location['latitude'].','.$location['longitude']:$location['address'].', '.$location['barangay'].', Davao City, Philippines';
 return 'https://www.google.com/maps/dir/?'.http_build_query(['api'=>1,'destination'=>$destination,'travelmode'=>'driving','dir_action'=>'navigate']);
}
