<?php
// ============================================================
//  Swift-Way Delivery — Multi-Carrier Registry & SVG Logos
//  10 Global & Regional Carriers + Swift-Way Express (In-House)
// ============================================================

/**
 * Return metadata for all supported delivery carriers.
 * Each entry includes brand colors, tracking prefix, tagline,
 * network label, and a crisp inline SVG logo renderer.
 */
function allCarriers(): array {
    return [
        'swiftway' => [
            'id'        => 'swiftway',
            'name'      => 'Swift-Way Express',
            'short'     => 'Swift-Way',
            'prefix'    => 'SWL',
            'primary'   => '#070B14',
            'accent'    => '#F59E0B',
            'text'      => '#FFFFFF',
            'badge_bg'  => '#FEF3C7',
            'badge_fg'  => '#92400E',
            'tagline'   => 'Direct In-House Priority Fleet',
            'network'   => 'Swift-Way Global Express Network',
            'is_house'  => true,
        ],
        'dhl' => [
            'id'        => 'dhl',
            'name'      => 'DHL Express',
            'short'     => 'DHL',
            'prefix'    => 'DHL',
            'primary'   => '#FFCC00',
            'accent'    => '#D40511',
            'text'      => '#111827',
            'badge_bg'  => '#FEF08A',
            'badge_fg'  => '#B91C1C',
            'tagline'   => 'Excellence. Simply Delivered.',
            'network'   => 'DHL Global Air & Courier Network',
            'is_house'  => false,
        ],
        'fedex' => [
            'id'        => 'fedex',
            'name'      => 'FedEx Express',
            'short'     => 'FedEx',
            'prefix'    => 'FDX',
            'primary'   => '#4D148C',
            'accent'    => '#FF6600',
            'text'      => '#FFFFFF',
            'badge_bg'  => '#F3E8FF',
            'badge_fg'  => '#4D148C',
            'tagline'   => 'Priority Air & Ground Freight',
            'network'   => 'FedEx Worldwide Express Network',
            'is_house'  => false,
        ],
        'ups' => [
            'id'        => 'ups',
            'name'      => 'UPS Worldwide',
            'short'     => 'UPS',
            'prefix'    => '1Z',
            'primary'   => '#351C15',
            'accent'    => '#FFB500',
            'text'      => '#FFFFFF',
            'badge_bg'  => '#FEF3C7',
            'badge_fg'  => '#451A03',
            'tagline'   => 'United Parcel Service Logistics',
            'network'   => 'UPS Supply Chain & Air Cargo',
            'is_house'  => false,
        ],
        'usps' => [
            'id'        => 'usps',
            'name'      => 'USPS Priority',
            'short'     => 'USPS',
            'prefix'    => 'USPS',
            'primary'   => '#004B87',
            'accent'    => '#DA291C',
            'text'      => '#FFFFFF',
            'badge_bg'  => '#DBEAFE',
            'badge_fg'  => '#1E3A8A',
            'tagline'   => 'United States Postal Priority',
            'network'   => 'USPS Domestic & International Mail',
            'is_house'  => false,
        ],
        'aramex' => [
            'id'        => 'aramex',
            'name'      => 'Aramex Courier',
            'short'     => 'Aramex',
            'prefix'    => 'ARM',
            'primary'   => '#DC291E',
            'accent'    => '#1F2937',
            'text'      => '#FFFFFF',
            'badge_bg'  => '#FEE2E2',
            'badge_fg'  => '#991B1B',
            'tagline'   => 'Global Express & Cross-Border',
            'network'   => 'Aramex International Logistics Hub',
            'is_house'  => false,
        ],
        'dpd' => [
            'id'        => 'dpd',
            'name'      => 'DPD Group',
            'short'     => 'DPD',
            'prefix'    => 'DPD',
            'primary'   => '#DC0032',
            'accent'    => '#414042',
            'text'      => '#FFFFFF',
            'badge_bg'  => '#FFE4E6',
            'badge_fg'  => '#9F1239',
            'tagline'   => 'European & Global Parcel Delivery',
            'network'   => 'DPD Geopost Parcel Network',
            'is_house'  => false,
        ],
        'royal_mail' => [
            'id'        => 'royal_mail',
            'name'      => 'Royal Mail',
            'short'     => 'Royal Mail',
            'prefix'    => 'RM',
            'primary'   => '#E2001A',
            'accent'    => '#FFCC00',
            'text'      => '#FFFFFF',
            'badge_bg'  => '#FEE2E2',
            'badge_fg'  => '#991B1B',
            'tagline'   => 'UK & International Tracked Mail',
            'network'   => 'Royal Mail International Tracked',
            'is_house'  => false,
        ],
        'maersk' => [
            'id'        => 'maersk',
            'name'      => 'Maersk Logistics',
            'short'     => 'Maersk',
            'prefix'    => 'MSK',
            'primary'   => '#00243D',
            'accent'    => '#42B0D5',
            'text'      => '#FFFFFF',
            'badge_bg'  => '#E0F2FE',
            'badge_fg'  => '#075985',
            'tagline'   => 'Integrated Ocean & Air Freight',
            'network'   => 'Maersk Global Container & Air',
            'is_house'  => false,
        ],
        'tnt' => [
            'id'        => 'tnt',
            'name'      => 'TNT Express',
            'short'     => 'TNT',
            'prefix'    => 'TNT',
            'primary'   => '#FF6600',
            'accent'    => '#1E293B',
            'text'      => '#FFFFFF',
            'badge_bg'  => '#FFEDD5',
            'badge_fg'  => '#9A3412',
            'tagline'   => 'Time-Critical Road & Air Express',
            'network'   => 'TNT European & Global Express',
            'is_house'  => false,
        ],
        'sf_express' => [
            'id'        => 'sf_express',
            'name'      => 'SF Express',
            'short'     => 'SF Express',
            'prefix'    => 'SF',
            'primary'   => '#18181B',
            'accent'    => '#DC2626',
            'text'      => '#FFFFFF',
            'badge_bg'  => '#F4F4F5',
            'badge_fg'  => '#18181B',
            'tagline'   => 'Asia-Pacific & Global Air Cargo',
            'network'   => 'SF International Express Network',
            'is_house'  => false,
        ],
    ];
}

function getCarrier(?string $id): array {
    $carriers = allCarriers();
    $key = strtolower(trim((string)$id));
    return $carriers[$key] ?? $carriers['swiftway'];
}

function isValidCarrier(string $id): bool {
    return array_key_exists(strtolower(trim($id)), allCarriers());
}

/**
 * Render a crisp, scalable SVG brand badge/logo for any supported carrier.
 */
function renderCarrierLogo(string $carrierId, int $height = 38): string {
    $id = strtolower(trim($carrierId));
    $h  = max(20, $height);
    $w  = (int)round($h * 3.1);

    switch ($id) {
        case 'dhl':
            return '<svg width="' . $w . '" height="' . $h . '" viewBox="0 0 124 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="DHL Express">'
                . '<rect width="124" height="40" rx="6" fill="#FFCC00"/>'
                . '<path d="M8 14H20L17 18H5L8 14ZM6 21H18L15 25H3L6 21Z" fill="#D40511"/>'
                . '<path d="M104 14H116L113 18H101L104 14ZM102 21H114L111 25H99L102 21Z" fill="#D40511"/>'
                . '<text x="60" y="27" text-anchor="middle" font-family="Plus Jakarta Sans,Arial Black,sans-serif" font-weight="900" font-style="italic" font-size="21" letter-spacing="1" fill="#D40511">DHL</text>'
                . '</svg>';

        case 'fedex':
            return '<svg width="' . $w . '" height="' . $h . '" viewBox="0 0 124 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="FedEx">'
                . '<rect width="124" height="40" rx="6" fill="#4D148C"/>'
                . '<text x="16" y="27" font-family="Plus Jakarta Sans,Arial Black,sans-serif" font-weight="900" font-size="20" fill="#FFFFFF">Fed</text>'
                . '<text x="58" y="27" font-family="Plus Jakarta Sans,Arial Black,sans-serif" font-weight="900" font-size="20" fill="#FF6600">Ex</text>'
                . '<rect x="16" y="31" width="92" height="2.5" rx="1.25" fill="#FF6600" opacity="0.85"/>'
                . '</svg>';

        case 'ups':
            return '<svg width="' . $w . '" height="' . $h . '" viewBox="0 0 124 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="UPS">'
                . '<rect width="124" height="40" rx="6" fill="#351C15"/>'
                . '<path d="M20 8H42V21C42 27.5 31 33 31 33C31 33 20 27.5 20 21V8Z" fill="#FFB500"/>'
                . '<path d="M22.5 10.5H39.5V20.5C39.5 25.5 31 30 31 30C31 30 22.5 25.5 22.5 20.5V10.5Z" fill="#351C15"/>'
                . '<text x="31" y="23" text-anchor="middle" font-family="Plus Jakarta Sans,Arial,sans-serif" font-weight="900" font-size="9.5" fill="#FFB500">UPS</text>'
                . '<text x="52" y="25" font-family="Plus Jakarta Sans,Arial,sans-serif" font-weight="800" font-size="14" fill="#FFFFFF">Worldwide</text>'
                . '</svg>';

        case 'usps':
            return '<svg width="' . $w . '" height="' . $h . '" viewBox="0 0 124 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="USPS">'
                . '<rect width="124" height="40" rx="6" fill="#004B87"/>'
                . '<path d="M12 28L20 12H36L28 28H12Z" fill="#FFFFFF" opacity="0.16"/>'
                . '<path d="M14 27L22 13L30 17L20 27H14Z" fill="#DA291C"/>'
                . '<text x="72" y="25.5" text-anchor="middle" font-family="Plus Jakarta Sans,Arial Black,sans-serif" font-weight="900" font-style="italic" font-size="17" letter-spacing="1" fill="#FFFFFF">USPS</text>'
                . '</svg>';

        case 'aramex':
            return '<svg width="' . $w . '" height="' . $h . '" viewBox="0 0 124 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Aramex">'
                . '<rect width="124" height="40" rx="6" fill="#DC291E"/>'
                . '<circle cx="22" cy="20" r="8" fill="#FFFFFF" opacity="0.2"/>'
                . '<path d="M18 23L22 14L26 23H23.5L22 19.5L20.5 23H18Z" fill="#FFFFFF"/>'
                . '<text x="72" y="25" text-anchor="middle" font-family="Plus Jakarta Sans,Arial,sans-serif" font-weight="800" font-size="16" fill="#FFFFFF">aramex</text>'
                . '</svg>';

        case 'dpd':
            return '<svg width="' . $w . '" height="' . $h . '" viewBox="0 0 124 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="DPD">'
                . '<rect width="124" height="40" rx="6" fill="#FFFFFF" stroke="#E2E8F0"/>'
                . '<path d="M22 9L34 15.5V27.5L22 34L10 27.5V15.5L22 9Z" fill="#DC0032"/>'
                . '<path d="M22 13L30 17.5L22 22L14 17.5L22 13Z" fill="#FFFFFF" opacity="0.3"/>'
                . '<text x="74" y="26" text-anchor="middle" font-family="Plus Jakarta Sans,Arial,sans-serif" font-weight="900" font-size="19" fill="#DC0032">dpd</text>'
                . '</svg>';

        case 'royal_mail':
            return '<svg width="' . $w . '" height="' . $h . '" viewBox="0 0 124 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Royal Mail">'
                . '<rect width="124" height="40" rx="6" fill="#E2001A"/>'
                . '<path d="M16 14L20 10L24 14L28 10L32 14V20H16V14Z" fill="#FFCC00"/>'
                . '<text x="74" y="24.5" text-anchor="middle" font-family="Plus Jakarta Sans,Arial,sans-serif" font-weight="800" font-size="13.5" fill="#FFFFFF">Royal Mail</text>'
                . '</svg>';

        case 'maersk':
            return '<svg width="' . $w . '" height="' . $h . '" viewBox="0 0 124 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Maersk">'
                . '<rect width="124" height="40" rx="6" fill="#00243D"/>'
                . '<rect x="12" y="10" width="20" height="20" rx="4" fill="#42B0D5"/>'
                . '<path d="M22 12L23.8 17.6L29.6 16.8L25 20.6L28.2 25.6L22 22.8L15.8 25.6L19 20.6L14.4 16.8L20.2 17.6L22 12Z" fill="#FFFFFF"/>'
                . '<text x="75" y="25" text-anchor="middle" font-family="Plus Jakarta Sans,Arial,sans-serif" font-weight="800" font-size="14" letter-spacing="1.2" fill="#FFFFFF">MAERSK</text>'
                . '</svg>';

        case 'tnt':
            return '<svg width="' . $w . '" height="' . $h . '" viewBox="0 0 124 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="TNT Express">'
                . '<rect width="124" height="40" rx="6" fill="#FF6600"/>'
                . '<circle cx="24" cy="20" r="10" fill="#FFFFFF"/>'
                . '<text x="24" y="23.5" text-anchor="middle" font-family="Plus Jakarta Sans,Arial,sans-serif" font-weight="900" font-size="9" fill="#FF6600">TNT</text>'
                . '<text x="77" y="25" text-anchor="middle" font-family="Plus Jakarta Sans,Arial,sans-serif" font-weight="800" font-size="14" fill="#FFFFFF">Express</text>'
                . '</svg>';

        case 'sf_express':
            return '<svg width="' . $w . '" height="' . $h . '" viewBox="0 0 124 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="SF Express">'
                . '<rect width="124" height="40" rx="6" fill="#18181B"/>'
                . '<circle cx="23" cy="20" r="10" fill="#DC2626"/>'
                . '<text x="23" y="24" text-anchor="middle" font-family="Plus Jakarta Sans,Arial,sans-serif" font-weight="900" font-size="10.5" fill="#FFFFFF">SF</text>'
                . '<text x="77" y="25" text-anchor="middle" font-family="Plus Jakarta Sans,Arial,sans-serif" font-weight="800" font-size="13.5" fill="#FFFFFF">SF Express</text>'
                . '</svg>';

        case 'swiftway':
        default:
            return '<svg width="' . $w . '" height="' . $h . '" viewBox="0 0 124 40" fill="none" xmlns="http://www.w3.org/2000/svg" aria-label="Swift-Way Express">'
                . '<rect width="124" height="40" rx="6" fill="#070B14"/>'
                . '<rect x="10" y="8" width="24" height="24" rx="6" fill="#F59E0B"/>'
                . '<path d="M14.5 17L28 14.5L24 19.5L28.5 21L16 25.5L19.5 20.5L14.5 17Z" fill="#070B14"/>'
                . '<text x="77" y="24.5" text-anchor="middle" font-family="Plus Jakarta Sans,Arial,sans-serif" font-weight="800" font-size="12.5" fill="#FFFFFF">Swift-Way</text>'
                . '</svg>';
    }
}

/**
 * Render a compact pill badge for tables and lists.
 */
function renderCarrierBadge(string $carrierId): string {
    $c = getCarrier($carrierId);
    return '<span class="carrier-pill" style="display:inline-flex;align-items:center;gap:6px;padding:3px 9px 3px 4px;border-radius:999px;background:' . $c['badge_bg'] . ';color:' . $c['badge_fg'] . ';font-size:.74rem;font-weight:700;white-space:nowrap;">'
        . renderCarrierLogo($c['id'], 20)
        . '<span>' . htmlspecialchars($c['short']) . '</span>'
        . '</span>';
}
