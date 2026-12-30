<?php
declare(strict_types=1);

function finara_logo(int $size = 30): string
{
    $s = max(16, min(64, $size));
    return '<svg class="brand-logo-svg" width="' . $s . '" height="' . $s . '" viewBox="0 0 32 32" fill="none" aria-hidden="true">'
        . '<rect width="32" height="32" rx="8" fill="#0E5A47"/>'
        . '<path d="M9.5 10h13" stroke="#FFFFFF" stroke-width="2.6" stroke-linecap="round"/>'
        . '<path d="M9.5 16h8.75" stroke="#FFFFFF" stroke-opacity="0.92" stroke-width="2.6" stroke-linecap="round"/>'
        . '<circle cx="10.8" cy="22.2" r="2.1" fill="#A7D7C5"/>'
        . '</svg>';
}

function finara_icon(string $name, int $size = 18, string $extraClass = ''): string
{
    static $paths = [
        'sidebar_rail'   => '<rect x="3.25" y="4.25" width="17.5" height="15.5" rx="4.25"/><path d="M8.5 8v8"/>',
        'dashboard'      => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.75"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.75"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.75"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.75"/>',
        'transaksi'      => '<path d="M7.5 18.5V5.5M7.5 5.5L4 9M7.5 5.5L11 9"/><path d="M16.5 5.5v13M16.5 18.5L13 15M16.5 18.5L20 15"/>',
        'anggaran'       => '<path d="M20.5 13A8.5 8.5 0 1 1 11 3.5V12h9.5z"/><path d="M14 3.5A8.5 8.5 0 0 1 20.5 10H14V3.5z"/>',
        'tabungan'       => '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4.5"/><circle cx="12" cy="12" r="1.25" fill="currentColor"/>',
        'tagihan'        => '<rect x="3.5" y="4.5" width="17" height="16" rx="2.25"/><path d="M8 2.75v3.25M16 2.75v3.25M3.5 9.5h17"/><path d="M9.25 14.75l2 2 3.75-4"/>',
        'laporan'        => '<path d="M14 3H6.5A2 2 0 0 0 4.5 5v14a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2V8.5L14 3z"/><path d="M14 3v5.5h5.5M8.5 13h7M8.5 16.5h4.5"/>',
        'notifikasi'     => '<path d="M18 8.75a6 6 0 1 0-12 0c0 6-2.5 7.75-2.5 7.75h17S18 14.75 18 8.75z"/><path d="M10.3 19.75a2 2 0 0 0 3.4 0"/>',
        'kategori'       => '<path d="M20.1 13.1l-6.7 6.7a2.1 2.1 0 0 1-3 0L3.75 13.1V4.75a1 1 0 0 1 1-1h8.35l7 7a1.75 1.75 0 0 1 0 2.35z"/><circle cx="8.25" cy="8.25" r="1.1" fill="currentColor" stroke="none"/>',
        'profil'         => '<circle cx="12" cy="8" r="3.75"/><path d="M4.75 19.75c0-3.5 3.25-6 7.25-6s7.25 2.5 7.25 6"/>',
        'users'          => '<circle cx="9" cy="7.75" r="3.5"/><path d="M3 19.5c0-3.2 2.7-5.25 6-5.25s6 2.05 6 5.25"/><path d="M16.25 4.75a3.1 3.1 0 0 1 0 6"/><path d="M21 19.5c0-2.4-1.6-4.2-3.75-4.8"/>',
        'chart_bar'      => '<path d="M5 20v-6.5M12 20V4.5M19 20v-10"/>',
        'logout'         => '<path d="M9.5 20H5.75a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2H9.5"/><path d="M15.5 16.5L20 12l-4.5-4.5M20 12H9.5"/>',
        'plus'           => '<path d="M12 5v14M5 12h14"/>',
        'menu'           => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'more'           => '<circle cx="6" cy="12" r="1.5" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.5" fill="currentColor" stroke="none"/><circle cx="18" cy="12" r="1.5" fill="currentColor" stroke="none"/>',
        'x'              => '<path d="M17.5 6.5L6.5 17.5M6.5 6.5l11 11"/>',
        'edit'           => '<path d="M11 4.5H5.5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V13"/><path d="M18.2 3.3a2 2 0 0 1 2.85 2.85L12.5 14.7l-3.75.95.95-3.75 8.5-8.6z"/>',
        'trash'          => '<path d="M4 6.5h16M18.25 6.5l-.95 12.6a2 2 0 0 1-2 1.9H8.7a2 2 0 0 1-2-1.9L5.75 6.5M10 10.75v5.5M14 10.75v5.5M9 6.5V4.5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'check'          => '<path d="M19.25 6.75L9.5 16.5 4.75 11.75"/>',
        'check_circle'   => '<circle cx="12" cy="12" r="8.75"/><path d="M8.75 12.25l2.25 2.25 4.25-4.5"/>',
        'alert_triangle' => '<path d="M10.4 4.2L2.35 18a1.85 1.85 0 0 0 1.6 2.75h16.1a1.85 1.85 0 0 0 1.6-2.75L13.6 4.2a1.85 1.85 0 0 0-3.2 0z"/><path d="M12 9.25v4"/><circle cx="12" cy="16.5" r="0.85" fill="currentColor" stroke="none"/>',
        'info'           => '<circle cx="12" cy="12" r="8.75"/><path d="M12 16v-4.25"/><circle cx="12" cy="8.25" r="0.85" fill="currentColor" stroke="none"/>',
        'search'         => '<circle cx="10.75" cy="10.75" r="6.75"/><path d="M20 20l-4.2-4.2"/>',
        'filter'         => '<path d="M4 6.5h16M7 12h10M10 17.5h4"/>',
        'download'       => '<path d="M20 15.25v3a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-3"/><path d="M7.75 10.5L12 14.75l4.25-4.25M12 14.75V3.75"/>',
        'printer'        => '<path d="M6.5 9V3.75h11V9"/><path d="M6.5 17.25H5a2 2 0 0 1-2-2v-4.25a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v4.25a2 2 0 0 1-2 2h-1.5"/><rect x="6.5" y="14" width="11" height="6.25" rx="1"/>',
        'trending_up'    => '<path d="M21 7l-7.5 7.5-4.25-4.25L3 16.5"/><path d="M16 7h5v5"/>',
        'trending_down'  => '<path d="M21 17l-7.5-7.5-4.25 4.25L3 7.5"/><path d="M16 17h5v-5"/>',
        'wallet'         => '<path d="M20.25 11.75V7.5A1.75 1.75 0 0 0 18.5 5.75H5.5a1.75 1.75 0 0 1 0-3.5h12v3.5"/><path d="M3.75 5.5v13a2 2 0 0 0 2 2h12.75a1.75 1.75 0 0 0 1.75-1.75v-3"/><rect x="15.75" y="11.5" width="5" height="4" rx="1.25"/>',
        'clock'          => '<circle cx="12" cy="12" r="8.75"/><path d="M12 7.5V12l3 2.25"/>',
        'calendar'       => '<rect x="3.5" y="4.5" width="17" height="16" rx="2.25"/><path d="M8 2.75v3.25M16 2.75v3.25M3.5 9.5h17"/>',
        'shield'         => '<path d="M12 20.75s7.25-3.5 7.25-9.25V5.5L12 3 4.75 5.5v6c0 5.75 7.25 9.25 7.25 9.25z"/><path d="M9.25 12l2 2 3.75-4"/>',
        'lock'           => '<rect x="4.25" y="10.75" width="15.5" height="9.75" rx="2.25"/><path d="M7.75 10.75V7.5a4.25 4.25 0 0 1 8.5 0v3.25"/>',
        'mail'           => '<rect x="3" y="4.75" width="18" height="14.5" rx="2.25"/><path d="M20.25 6.75L12 12.75 3.75 6.75"/>',
        'eye'            => '<path d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12s-3.5 6.75-9.75 6.75S2.25 12 2.25 12z"/><circle cx="12" cy="12" r="2.75"/>',
        'eye_off'        => '<path d="M17.8 17.8A9.8 9.8 0 0 1 12 19.25C5.75 19.25 2.25 12 2.25 12a17 17 0 0 1 4.75-5.5M9.9 4.8A9.4 9.4 0 0 1 12 4.75c6.25 0 9.75 7.25 9.75 7.25a17 17 0 0 1-2.1 3.1M3.25 3.25l17.5 17.5"/>',
        'arrow_left'     => '<path d="M19 12H5M11.5 18.5L5 12l6.5-6.5"/>',
        'arrow_right'    => '<path d="M5 12h14M12.5 5.5L19 12l-6.5 6.5"/>',
        'chevron_left'   => '<path d="M14.5 6.5L9 12l5.5 5.5"/>',
        'chevron_right'  => '<path d="M9.5 6.5L15 12l-5.5 5.5"/>',
        'chevron_down'   => '<path d="M6.5 9.5L12 15l5.5-5.5"/>',
        'book'           => '<path d="M4.5 18.75A2.25 2.25 0 0 1 6.75 16.5H19.5"/><path d="M6.75 3H19.5v18H6.75a2.25 2.25 0 0 1-2.25-2.25V5.25A2.25 2.25 0 0 1 6.75 3z"/>',
        'home'           => '<path d="M3.75 10.5L12 3.5l8.25 7v8.75a1.5 1.5 0 0 1-1.5 1.5h-4.5v-5.5h-4.5v5.5h-4.5a1.5 1.5 0 0 1-1.5-1.5V10.5z"/>',
        'store'          => '<path d="M3.75 9.25l1.25-5h14l1.25 5M5 9.25v10.25h14V9.25M9.25 19.5v-5.25h5.5v5.25"/>',
        'refresh'        => '<path d="M20.5 4.75v5h-5M19.25 14.5a8 8 0 1 1-2-8.5l3.25 3.75"/>',
        'key'            => '<circle cx="8" cy="15" r="4.5"/><path d="M20.25 3.75L11.5 12.5M15.75 8.25l2.75 2.75 2.25-2.25-2.75-2.75"/>',
    ];

    $inner = $paths[$name] ?? $paths['info'];
    $cls = trim('ico ' . $extraClass);
    return '<svg class="' . e($cls) . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
}
