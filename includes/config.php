<?php
declare(strict_types=1);

/**
 * Central shop configuration: location, coordinates, delivery fees, and payment methods.
 */

const SHOP_LOCATION = [
    'name' => 'XGAMERtechnologies',
    'address' => 'Shop 501 (5th Floor), Veteran House (Graffins College), Moi Avenue, Nairobi',
    'short_address' => 'Shop 501, 5th Floor, Veteran House, Moi Avenue, Nairobi',
    'phone_primary' => '+254786178372',
    'phone_secondary' => '+254726178372',
    'whatsapp_digits' => '254786178372',
    'hours' => 'Mon - Sat: 8:30 AM - 6:30 PM',
    // Verified coordinates for Veteran House, Moi Avenue, Nairobi CBD
    'lat' => -1.282333,
    'lng' => 36.822361,
    'osm_zoom' => 17,
    'osm_bbox' => '36.8195,-1.2845,36.8252,-1.2802',
];

const DELIVERY_CONFIG = [
    'free_cbd_threshold' => 15000,
    'zones' => [
        'nairobi_cbd' => [
            'label' => 'Nairobi CBD',
            'fee' => 300,
            'free_above' => 15000,
            'eta' => 'Same-day (2 - 4 hours)',
        ],
        'nairobi_suburbs' => [
            'label' => 'Nairobi Suburbs (Westlands, Kilimani, Karen, South B/C, Kasarani, etc.)',
            'fee' => 500,
            'free_above' => null,
            'eta' => 'Same-day or next business day',
        ],
        'nationwide' => [
            'label' => 'Outside Nairobi (Nationwide Courier)',
            'fee' => 800,
            'free_above' => null,
            'eta' => '1 - 2 business days via courier',
        ],
    ],
];

const PAYMENT_CONFIG = [
    'mpesa' => [
        'enabled' => true,
        'type' => 'Till Number (Buy Goods)',
        'number' => 'CONFIRM_TILL_NUMBER',
        'account_name' => 'XGAMERtechnologies (K) Ltd',
    ],
    'pay_on_delivery' => [
        'enabled' => true,
    ],
    'bank_transfer' => [
        'enabled' => true,
        'bank_name' => 'CONFIRM_BANK_NAME',
        'account_name' => 'XGAMERtechnologies (K) Ltd',
        'account_number' => 'CONFIRM_ACCOUNT_NUMBER',
        'branch' => 'Nairobi CBD',
    ],
];

/**
 * Build OpenStreetMap embed URL from central coordinates.
 */
function shop_osm_embed_url(): string
{
    $lat = SHOP_LOCATION['lat'];
    $lng = SHOP_LOCATION['lng'];
    $bbox = rawurlencode(SHOP_LOCATION['osm_bbox']);
    return sprintf(
        'https://www.openstreetmap.org/export/embed.html?bbox=%s&layer=mapnik&marker=%s,%s',
        $bbox,
        rawurlencode((string) $lat),
        rawurlencode((string) $lng)
    );
}

/**
 * Build OpenStreetMap directions URL to the shop.
 */
function shop_osm_directions_url(): string
{
    return sprintf(
        'https://www.openstreetmap.org/directions?to=%s,%s#map=%d/%s/%s',
        rawurlencode((string) SHOP_LOCATION['lat']),
        rawurlencode((string) SHOP_LOCATION['lng']),
        (int) SHOP_LOCATION['osm_zoom'],
        rawurlencode((string) SHOP_LOCATION['lat']),
        rawurlencode((string) SHOP_LOCATION['lng'])
    );
}

/**
 * Build Google Maps URL for the shop.
 */
function shop_google_maps_url(): string
{
    $query = rawurlencode('Veteran House, Moi Avenue, Nairobi');
    return sprintf(
        'https://www.google.com/maps/search/?api=1&query=%s&query_place_id=',
        $query
    );
}
