<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Theme: fanavarmoove (child of Moove)
 * - Sheets-only (no SCSS pipeline) for max compatibility Moodle 5.x
 * - Custom renderer + login mustache handle the login UI
 */

$THEME->name    = 'fanavarmoove';
$THEME->parents = ['moove', 'boost']; // inherit from Moove, then Boost

// Load plain CSS sheets (order matters: last wins)
$THEME->sheets = [
    'vazir',          // optional: your font-face
    'footer',         // optional: your footer overrides
    /* 'login', */     // keep disabled to avoid conflicts
    'fanavar-swish',  // <<< must be last
];

// Use our overridden renderers (required for custom login renderer)
$THEME->rendererfactory = 'theme_overridden_renderer_factory';

// Icon system + RTL
$THEME->iconsystem = \core\output\icon_system::FONTAWESOME;
$THEME->rtlmode    = true;

// We don't rely on SCSS presets/callbacks. Keep them empty to avoid pipeline.
$THEME->scss               = null;
$THEME->prescsscallback    = null;
$THEME->extrascsscallback  = null;

// Inherit all layouts from parents (Moove/Boost). No custom layouts here.
// $THEME->layouts = [];

// Keep theme visible in selector
$THEME->hidefromselector = false;

// Optional editor sheet(s)
$THEME->editor_sheets = [];
