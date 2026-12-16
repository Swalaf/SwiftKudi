<?php
return [
 // Takedown blocklist (DMCA 2026-11-17, Awesome Motive via Red Points): never import these plugins or this publisher again.
 // Stopped 2026-11-17: the products marketplace is retired and third-party product listings drew a DMCA notice.
 'wordpress'=>['name'=>'WordPress.org','adapter'=>'wordpress','interval_hours'=>24,'enabled'=>false,
  'blocked_slugs'=>['google-analytics-for-wordpress','wpforms-lite','wp-mail-smtp','all-in-one-seo-pack','optinmonster','duplicator','seedprod','coming-soon','rafflepress','pushengage','wp-charitable','easy-digital-downloads','userfeedback-lite','insert-headers-and-footers','wp-simple-pay','sugar-calendar-lite','affiliate-wp','envira-gallery-lite','smash-balloon-social-photo-feed','custom-facebook-feed'],
  'blocked_authors'=>['awesome motive','monsterinsights','wpforms','aioseo','optinmonster','seedprod','smash balloon','wpbeginner','syed balkhi'],'terms'=>'https://developer.wordpress.org/reference/functions/plugins_api/'],
 'adafruit'=>['name'=>'Adafruit','adapter'=>'adafruit','interval_hours'=>6,'enabled'=>false,'terms'=>'https://www.adafruit.com/products_api',
  'shipping_evidence'=>'https://www.adafruit.com/shipping_locations','shipping_countries'=>['NG','US','GB','CA','AU','GH','KE','ZA'],'shipping_reviewed_on'=>'2026-10-20'],
 'osm-lagos'=>['name'=>'OpenStreetMap','adapter'=>'osm','interval_hours'=>24,'country'=>'NG','city'=>'Lagos','bbox'=>'6.42,3.38,6.48,3.46'],
 'osm-abuja'=>['name'=>'OpenStreetMap','adapter'=>'osm','interval_hours'=>24,'country'=>'NG','city'=>'Abuja','bbox'=>'8.95,7.30,9.15,7.60'],
 'osm-ibadan'=>['name'=>'OpenStreetMap','adapter'=>'osm','interval_hours'=>24,'country'=>'NG','city'=>'Ibadan','bbox'=>'7.32,3.82,7.48,4.02'],
 'osm-port-harcourt'=>['name'=>'OpenStreetMap','adapter'=>'osm','interval_hours'=>24,'country'=>'NG','city'=>'Port Harcourt','bbox'=>'4.74,6.94,4.90,7.10'],
 'osm-kano'=>['name'=>'OpenStreetMap','adapter'=>'osm','interval_hours'=>24,'country'=>'NG','city'=>'Kano','bbox'=>'11.94,8.44,12.08,8.60'],
 'osm-lagos-mainland'=>['name'=>'OpenStreetMap','adapter'=>'osm','interval_hours'=>24,'country'=>'NG','city'=>'Lagos','bbox'=>'6.48,3.25,6.65,3.40'],
 'osm-accra'=>['name'=>'OpenStreetMap','adapter'=>'osm','interval_hours'=>24,'country'=>'GH','city'=>'Accra','bbox'=>'5.50,-0.30,5.70,-0.05'],
 'osm-nairobi'=>['name'=>'OpenStreetMap','adapter'=>'osm','interval_hours'=>24,'country'=>'KE','city'=>'Nairobi','bbox'=>'-1.35,36.70,-1.20,36.95'],
 'osm-london'=>['name'=>'OpenStreetMap','adapter'=>'osm','interval_hours'=>24,'country'=>'GB','city'=>'London','bbox'=>'51.50,-0.14,51.53,-0.09'],
];
