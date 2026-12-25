<?php
defined('MOODLE_INTERNAL') || die();
global $CFG;
$self = basename(__FILE__); // e.g. maintenance.php
$moove = $CFG->dirroot . '/theme/moove/layout/' . $self;
$boost = $CFG->dirroot . '/theme/boost/layout/' . $self;
if (is_readable($moove)) {
    require($moove);
} elseif (is_readable($boost)) {
    require($boost);
} else {
    throw new moodle_exception('layoutfilenotfound', 'error', '', $self);
}
