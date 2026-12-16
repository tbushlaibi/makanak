<?php
// includes/icons.php - Small SVG icons drawn by hand (no icon library).
// Usage: echo icon('phone');
// Every icon is 24x24, uses the text colour (currentColor) and is hidden
// from screen readers, because the text next to it already says what it is.

function icon($name) {
    $paths = [
        // Map pin
        'location' => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        // Two people
        'people'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><circle cx="17" cy="9" r="2.5"/><path d="M16 14.2c3 .2 5.5 2.4 5.5 5.8"/>',
        // Phone handset
        'phone'    => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2z"/>',
        // Folded map
        'map'      => '<path d="M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14M15 6v14"/>',
        // Calendar
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        // Price tag
        'tag'      => '<path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9-9-9z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        // Building (hall)
        'hall'     => '<path d="M3 21h18M5 21V9l7-5 7 5v12"/><path d="M9 21v-6h6v6"/>',
        // Clock (pending)
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        // Tick in a circle
        'check'    => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        // Person
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/>',
        // Search (magnifying glass)
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        // Small tick (used for facility chips)
        'tick'     => '<path d="m5 12 5 5 9-10"/>',
        // Car (parking)
        'car'      => '<path d="M5 17h14v-5l-2-5H7l-2 5v5z"/><path d="M5 12h14"/><circle cx="8" cy="17" r="1.5"/><circle cx="16" cy="17" r="1.5"/>',
        // Snowflake (air conditioning)
        'snow'     => '<path d="M12 3v18M4.2 7.5l15.6 9M4.2 16.5l15.6-9"/>',
        // Plate and fork (catering)
        'food'     => '<circle cx="13" cy="12" r="6"/><path d="M4 4v6a2 2 0 0 0 2 2v8M6 4v4"/>',
        // Microphone (sound system)
        'mic'      => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/>',
        // Star (stage)
        'star'     => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
        // Moon (prayer room)
        'moon'     => '<path d="M20 14.5A8 8 0 1 1 9.5 4 6.5 6.5 0 0 0 20 14.5z"/>',
        // Two doors (separate ladies section)
        'doors'    => '<rect x="3" y="4" width="8" height="17" rx="1"/><rect x="13" y="4" width="8" height="17" rx="1"/><path d="M9 13h.01M15 13h.01"/>',
        // Wheelchair
        'wheel'    => '<circle cx="12" cy="4.5" r="1.5"/><path d="M12 7v6h5l2 5"/><path d="M9 10.5a6 6 0 1 0 7.5 7"/>',
        // Menu (three lines)
        'menu'     => '<path d="M4 6h16M4 12h16M4 18h16"/>',
    ];
    if (!isset($paths[$name])) {
        return '';
    }
    return '<svg class="icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor"'
         . ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         . $paths[$name] . '</svg>';
}

// The icon to show next to each facility name (facilities table)
function facility_icon($facility_name) {
    $icons = [
        'Parking'                => 'car',
        'Air Conditioning'       => 'snow',
        'Catering'               => 'food',
        'Stage'                  => 'star',
        'Sound System'           => 'mic',
        'Separate Ladies Section'=> 'doors',
        'Prayer Room'            => 'moon',
        'Wheelchair Access'      => 'wheel',
    ];
    return icon($icons[$facility_name] ?? 'tick');
}
?>
