<?php
/**
 * Ahmedabad PG Manager — Custom New-Style Icon System
 * Architectural Geometric Aesthetic with Dual-Tone Accents
 */

function get_app_icon($name, $size = 20, $class = '', $color = 'currentColor') {
    $strokeWidth = '2';
    $w = (int)$size;
    $h = (int)$size;
    
    $icons = [
        // Brand & Heritage
        'logo' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 64 64" fill="none" class="{$class}" xmlns="http://www.w3.org/2000/svg">
  <circle cx="32" cy="32" r="28" stroke="rgba(255,255,255,0.25)" stroke-width="1.5" stroke-dasharray="3 3"/>
  <circle cx="32" cy="32" r="21" stroke="rgba(255,255,255,0.3)" stroke-width="1.5"/>
  <path d="M20 48V32C20 25.3726 25.3726 20 32 20C38.6274 20 44 25.3726 44 32V48" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round"/>
  <path d="M26 48V28L32 23L38 28V48" fill="rgba(255, 255, 255, 0.22)" stroke="#93c5fd" stroke-width="1.75" stroke-linejoin="round"/>
  <rect x="29" y="30" width="2.5" height="3" rx="0.75" fill="#fef08a"/>
  <rect x="32.5" y="30" width="2.5" height="3" rx="0.75" fill="#fef08a"/>
  <rect x="29" y="36" width="2.5" height="3" rx="0.75" fill="#a7f3d0"/>
  <rect x="32.5" y="36" width="2.5" height="3" rx="0.75" fill="#a7f3d0"/>
  <path d="M32 14C33.5 17 37 18 39 17C38 19.5 35 21 32 20C29 21 26 19.5 25 17C27 18 30.5 17 32 14Z" fill="#38bdf8"/>
  <line x1="16" y1="48" x2="48" y2="48" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round"/>
  <circle cx="32" cy="11" r="2.5" fill="#fbbf24"/>
</svg>
SVG,

        // Core Dashboard & Sidebar Icons
        'dashboard' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <rect x="3" y="3" width="7" height="9" rx="1" fill="currentColor" fill-opacity="0.1"/>
  <rect x="14" y="3" width="7" height="5" rx="1" fill="currentColor" fill-opacity="0.1"/>
  <rect x="14" y="12" width="7" height="9" rx="1" fill="currentColor" fill-opacity="0.1"/>
  <rect x="3" y="16" width="7" height="5" rx="1" fill="currentColor" fill-opacity="0.1"/>
</svg>
SVG,

        'properties' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <rect x="4" y="2" width="16" height="20" rx="2" fill="currentColor" fill-opacity="0.08"/>
  <path d="M9 22v-4h6v4"/>
  <path d="M8 6h.01M16 6h.01M8 10h.01M16 10h.01M8 14h.01M16 14h.01"/>
</svg>
SVG,

        'bookings' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" fill="currentColor" fill-opacity="0.08"/>
  <polyline points="14 2 14 8 20 8"/>
  <line x1="16" y1="13" x2="8" y2="13"/>
  <line x1="16" y1="17" x2="8" y2="17"/>
  <polyline points="10 9 9 9 8 9"/>
</svg>
SVG,

        'finance' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <rect x="2" y="5" width="20" height="14" rx="3" fill="currentColor" fill-opacity="0.08"/>
  <line x1="2" y1="10" x2="22" y2="10"/>
  <circle cx="7" cy="15" r="1" fill="currentColor"/>
  <circle cx="12" cy="15" r="1" fill="currentColor"/>
</svg>
SVG,

        'complaints' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z" fill="currentColor" fill-opacity="0.1"/>
</svg>
SVG,

        'facilities' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" fill="currentColor" fill-opacity="0.12"/>
</svg>
SVG,

        'reports' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <line x1="18" y1="20" x2="18" y2="10"/>
  <line x1="12" y1="20" x2="12" y2="4"/>
  <line x1="6" y1="20" x2="6" y2="14"/>
</svg>
SVG,

        'logout' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
  <polyline points="16 17 21 12 16 7"/>
  <line x1="21" y1="12" x2="9" y2="12"/>
</svg>
SVG,

        // 5 Executive KPI Metric Icons
        'kpi_revenue' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <rect x="2" y="5" width="20" height="14" rx="3" stroke="{$color}" fill="currentColor" fill-opacity="0.08"/>
  <circle cx="12" cy="12" r="3.5" stroke="{$color}"/>
  <path d="M6 9h.01M18 15h.01"/>
  <path d="M12 9.5v5M10.5 11h3"/>
</svg>
SVG,
        'gross_collections' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <rect x="2" y="5" width="20" height="14" rx="3" stroke="{$color}" fill="currentColor" fill-opacity="0.08"/>
  <circle cx="12" cy="12" r="3.5" stroke="{$color}"/>
  <path d="M6 9h.01M18 15h.01"/>
  <path d="M12 9.5v5M10.5 11h3"/>
</svg>
SVG,

        'kpi_occupancy' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M2 18V8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v10"/>
  <path d="M2 14h20"/>
  <circle cx="6" cy="11" r="1.5" fill="currentColor"/>
  <circle cx="14" cy="11" r="1.5" fill="currentColor"/>
  <path d="M4 18v2M20 18v2"/>
</svg>
SVG,
        'bed_occupancy' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M2 18V8a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v10"/>
  <path d="M2 14h20"/>
  <circle cx="6" cy="11" r="1.5" fill="currentColor"/>
  <circle cx="14" cy="11" r="1.5" fill="currentColor"/>
  <path d="M4 18v2M20 18v2"/>
</svg>
SVG,

        'kpi_beds' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M3 18v-7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v7"/>
  <path d="M3 14h18"/>
  <circle cx="7" cy="11.5" r="1.5" fill="currentColor" fill-opacity="0.2"/>
  <circle cx="17" cy="7" r="4" fill="currentColor" fill-opacity="0.1" stroke="{$color}"/>
  <path d="M15.5 7l1 1 2-2"/>
  <path d="M5 18v3M19 18v3"/>
</svg>
SVG,
        'vacant_beds' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M3 18v-7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v7"/>
  <path d="M3 14h18"/>
  <circle cx="7" cy="11.5" r="1.5" fill="currentColor" fill-opacity="0.2"/>
  <circle cx="17" cy="7" r="4" fill="currentColor" fill-opacity="0.1" stroke="{$color}"/>
  <path d="M15.5 7l1 1 2-2"/>
  <path d="M5 18v3M19 18v3"/>
</svg>
SVG,

        'kpi_sla' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <circle cx="12" cy="13" r="8" stroke="{$color}" fill="currentColor" fill-opacity="0.06"/>
  <path d="M12 9v4l2.5 2"/>
  <path d="M9 3h6"/>
  <path d="M19.5 5.5l1.5 1.5"/>
</svg>
SVG,
        'resolution_sla' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <circle cx="12" cy="13" r="8" stroke="{$color}" fill="currentColor" fill-opacity="0.06"/>
  <path d="M12 9v4l2.5 2"/>
  <path d="M9 3h6"/>
  <path d="M19.5 5.5l1.5 1.5"/>
</svg>
SVG,

        'kpi_yield' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M3 20h18"/>
  <rect x="5" y="12" width="3" height="8" rx="1" fill="currentColor" fill-opacity="0.15"/>
  <rect x="10.5" y="8" width="3" height="12" rx="1" fill="currentColor" fill-opacity="0.25"/>
  <rect x="16" y="4" width="3" height="16" rx="1" fill="currentColor" fill-opacity="0.4"/>
  <path d="M5 9l5.5-4 5.5 3 4-4"/>
  <path d="M20 4v4h-4"/>
</svg>
SVG,
        'revpab_yield' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M3 20h18"/>
  <rect x="5" y="12" width="3" height="8" rx="1" fill="currentColor" fill-opacity="0.15"/>
  <rect x="10.5" y="8" width="3" height="12" rx="1" fill="currentColor" fill-opacity="0.25"/>
  <rect x="16" y="4" width="3" height="16" rx="1" fill="currentColor" fill-opacity="0.4"/>
  <path d="M5 9l5.5-4 5.5 3 4-4"/>
  <path d="M20 4v4h-4"/>
</svg>
SVG,

        // Flag & Grievance Report Icons
        'flag' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z" fill="currentColor" fill-opacity="0.15"/>
  <line x1="4" y1="22" x2="4" y2="15"/>
  <circle cx="12" cy="8" r="1.5" fill="currentColor"/>
</svg>
SVG,

        'shield_alert' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" fill="currentColor" fill-opacity="0.08"/>
  <line x1="12" y1="8" x2="12" y2="12"/>
  <line x1="12" y1="16" x2="12.01" y2="16"/>
</svg>
SVG,

        'shield_verified' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" fill="currentColor" fill-opacity="0.12"/>
  <path d="M9 12l2 2 4-4"/>
</svg>
SVG,

        // Navigation & Dashboard Icons
        'building' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <rect x="4" y="2" width="16" height="20" rx="2" fill="currentColor" fill-opacity="0.06"/>
  <path d="M9 22v-4h6v4"/>
  <path d="M8 6h.01M16 6h.01M8 10h.01M16 10h.01M8 14h.01M16 14h.01"/>
</svg>
SVG,

        'users' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
  <circle cx="9" cy="7" r="4" fill="currentColor" fill-opacity="0.1"/>
  <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
  <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
</svg>
SVG,

        'trending_up' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/>
  <polyline points="17 6 23 6 23 12"/>
</svg>
SVG,

        'download' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
  <polyline points="7 10 12 15 17 10"/>
  <line x1="12" y1="15" x2="12" y2="3"/>
</svg>
SVG,

        'filter' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <line x1="4" y1="21" x2="4" y2="14"/>
  <line x1="4" y1="10" x2="4" y2="3"/>
  <line x1="12" y1="21" x2="12" y2="12"/>
  <line x1="12" y1="8" x2="12" y2="3"/>
  <line x1="20" y1="21" x2="20" y2="16"/>
  <line x1="20" y1="12" x2="20" y2="3"/>
  <line x1="1" y1="14" x2="7" y2="14"/>
  <line x1="9" y1="8" x2="15" y2="8"/>
  <line x1="17" y1="16" x2="23" y2="16"/>
</svg>
SVG,

        'check_circle' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
  <polyline points="22 4 12 14.01 9 11.01"/>
</svg>
SVG,

        'clock' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <circle cx="12" cy="12" r="10"/>
  <polyline points="12 6 12 12 16 14"/>
</svg>
SVG,

        'map_pin' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" fill="currentColor" fill-opacity="0.1"/>
  <circle cx="12" cy="10" r="3"/>
</svg>
SVG,

        'rupee' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M6 3h12M6 8h12M6 13l7.5 8M6 8h4.5a3.5 3.5 0 0 0 0-7H6v12"/>
</svg>
SVG,

        // Amenities
        'wifi' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M5 12.55a11 11 0 0 1 14.08 0"/>
  <path d="M1.42 9a16 16 0 0 1 21.16 0"/>
  <path d="M8.53 16.11a6 6 0 0 1 6.95 0"/>
  <line x1="12" y1="20" x2="12.01" y2="20"/>
</svg>
SVG,

        'food' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M18 8h1a4 4 0 0 1 0 8h-1"/>
  <path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/>
  <line x1="6" y1="1" x2="6" y2="4"/>
  <line x1="10" y1="1" x2="10" y2="4"/>
  <line x1="14" y1="1" x2="14" y2="4"/>
</svg>
SVG,

        'ac' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M12 2v20M17 5l-5 5-5-5M17 19l-5-5-5 5M2 12h20M5 7l5 5-5 5M19 7l-5 5 5 5"/>
</svg>
SVG,

        'cctv' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M3 11l15-7 3 5-15 7z"/>
  <path d="M7 16l-3 5h6l1.5-2.5"/>
  <circle cx="17" cy="8" r="1.5" fill="currentColor"/>
</svg>
SVG,

        'power_backup' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2" fill="currentColor" fill-opacity="0.15"/>
</svg>
SVG,

        'search' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <circle cx="11" cy="11" r="8"/>
  <line x1="21" y1="21" x2="16.65" y2="16.65"/>
</svg>
SVG,

        'alert_triangle' => <<<SVG
<svg width="{$w}" height="{$h}" viewBox="0 0 24 24" fill="none" stroke="{$color}" stroke-width="{$strokeWidth}" stroke-linecap="round" stroke-linejoin="round" class="{$class}">
  <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
  <line x1="12" y1="9" x2="12" y2="13"/>
  <line x1="12" y1="17" x2="12.01" y2="17"/>
</svg>
SVG,
    ];
    
    return $icons[$name] ?? "<!-- icon: {$name} -->";
}

function render_icon($name, $size = 20, $class = '', $color = 'currentColor') {
    echo get_app_icon($name, $size, $class, $color);
}
