<?php
declare(strict_types=1);

/*
 * SINGLE SOURCE OF TRUTH for every dropdown and the materials catalog.
 * Stored in DB as the short code (left side); the label (right side) can be renamed freely.
 * Never delete a code that is already used in saved inspections — mark it 'retired' instead (CR).
 * [A] = ASSUMPTION, to be confirmed by the client (see docs/STATE.md).
 */
return [
    // Section 3 — Technical site assessment (client spec)
    'building_type' => ['old' => 'Old', 'modern' => 'Modern'],
    'sealing'       => ['good' => 'Good', 'average' => 'Average', 'poor' => 'Poor'],          // [A] ADR-0004
    'dampness'      => ['none' => 'No Dampness', 'moderate' => 'Moderate', 'bad' => 'Bad'],
    'leakages'      => ['none' => 'None', 'few' => 'Few', 'many' => 'Many'],
    'ac_type'       => ['normal' => 'Normal', 'fcu' => 'FCU'],
    'fresh_air'     => ['none' => 'None', 'inline_fan' => 'Inline Fan', 'tfa' => 'TFA', 'hybrid' => 'Hybrid'],
    'site_type'     => ['living' => 'Living', 'renovation' => 'Under Renovation', 'construction' => 'Under Construction'],
    'building'      => ['interconnected' => 'Interconnected', 'independent' => 'Independent Floor'],
    'outside_air'   => ['normal' => 'Normal', 'chemical' => 'Chemical'],

    // Section 4 — Installation requirements
    'yes_no' => ['1' => 'Yes', '0' => 'No'],
    'installation_type' => [                                                                    // [A]
        'glass'   => 'Through glass (window/door)',
        'wall'    => 'Through wall (core cut)',
        'grill'   => 'Through grill / ventilator',
        'balcony' => 'Balcony / open area',
        'other'   => 'Other',
    ],
    'mounting_type' => [
        'ceiling'          => 'Ceiling Mounted',
        'wall'             => 'Wall Mounted',
        'floor'            => 'Floor Mounted',
        'ceiling_trapdoor' => 'Ceiling Mounted with Trap Door',
    ],
    'cutting' => [                                                                              // [A] multi-select
        'none'  => 'None',
        'glass' => 'Glass cut',
        'core'  => 'Core cut (wall)',
        'grill' => 'Grill cut',
        'ply'   => 'Plywood / panel cut',
    ],
    'glass_type'   => ['normal' => 'Normal (can be cut)', 'toughened' => 'Toughened (must be replaced)'], // [A]
    'ducting_type' => ['flexible' => 'Flexible duct', 'pvc' => 'PVC pipe', 'gi' => 'GI duct', 'other' => 'Other'], // [A]

    // Materials checklist (F03). unit: m, ft, nos. has_size: ask for size text (e.g. 6 inch, 15x36 inch)
    'materials' => [
        'core_cut'      => ['label' => 'Core cut',                'unit' => 'nos', 'has_size' => true],
        'glass_cut'     => ['label' => 'Glass cut',               'unit' => 'nos', 'has_size' => false],
        'glass_replace' => ['label' => 'Glass replacement',       'unit' => 'nos', 'has_size' => true],
        'grill_cut'     => ['label' => 'Grill cut',               'unit' => 'nos', 'has_size' => false],
        'ply_cut'       => ['label' => 'Plywood cut',             'unit' => 'nos', 'has_size' => false],
        'ms_stand'      => ['label' => 'MS stand',                'unit' => 'nos', 'has_size' => false],
        'lhs'           => ['label' => 'LHS',                     'unit' => 'nos', 'has_size' => false], // [A] meaning
        'rhs'           => ['label' => 'RHS',                     'unit' => 'nos', 'has_size' => false], // [A] meaning
        'wire'          => ['label' => 'Electric wire',           'unit' => 'm',   'has_size' => false],
        'elec_board'    => ['label' => 'Electric board',          'unit' => 'nos', 'has_size' => false],
        'elbow'         => ['label' => 'Elbow',                   'unit' => 'nos', 'has_size' => true],
        'clamp'         => ['label' => 'Clamp',                   'unit' => 'nos', 'has_size' => false],
        'flex_duct'     => ['label' => 'Flexible duct',           'unit' => 'm',   'has_size' => true],
        'pvc_pipe'      => ['label' => 'PVC pipe',                'unit' => 'ft',  'has_size' => true],
        'thread_rod'    => ['label' => 'Thread rod',              'unit' => 'nos', 'has_size' => false],
        'acrylic_sheet' => ['label' => 'Acrylic sheet',           'unit' => 'nos', 'has_size' => true],
        'ladder'        => ['label' => 'Ladder / access equipment', 'unit' => 'nos', 'has_size' => false],
    ],

    'photo_category' => [
        'site'      => 'Site Photos',
        'location'  => 'Installation Location Photos',
        'annotated' => 'Annotated Installation Photos',
        'customer'  => 'Customer Uploads',
    ],

    'status' => [
        'lead' => 'Lead', 'visit_scheduled' => 'Visit Scheduled', 'draft' => 'Draft',
        'submitted' => 'Inspected', 'quoted' => 'Quoted', 'material_ready' => 'Material Ready',
        'scheduled' => 'Install Scheduled', 'installed' => 'Installed', 'closed' => 'Closed',
    ],

    // F07
    'stage_close_reason' => ['completed' => 'Completed', 'not_proceeding' => 'Not proceeding', 'duplicate' => 'Duplicate'],

    'roles' => ['admin' => 'Admin', 'engineer' => 'Engineer', 'office' => 'Office'],

    // F08 remote self-survey (CR-0002)
    'pc_role' => ['owner' => 'Owner', 'family' => 'Family member', 'staff' => 'Staff (house manager, PA)', 'office_admin' => 'Office admin'],
    'pc_property_type' => [
        'apartment'     => 'Apartment (high-rise)',
        'builder_floor' => 'Builder floor',
        'villa'         => 'Independent house / villa',
        'farmhouse'     => 'Farmhouse',
        'office'        => 'Office',
    ],
    'pc_building_age' => ['old' => 'Old', 'modern' => 'Modern (under 10 years)', 'unknown' => "Don't know"],
    'pc_site_status'  => ['living' => 'Living', 'renovation' => 'Under renovation', 'construction' => 'Under construction', 'unknown' => "Don't know"],
    'pc_building'     => ['interconnected' => 'Interconnected', 'independent' => 'Independent floor', 'unknown' => "Don't know"],
    'pc_ac'           => ['split' => 'Split / window AC', 'central' => 'Central / VRV with ducts', 'unknown' => "Don't know"],
    'pc_fresh_air'    => ['none' => 'None', 'exhaust' => 'Exhaust fan', 'tfa' => 'TFA', 'unknown' => "Don't know"],
    'pc_dampness'     => ['none' => 'None', 'moderate' => 'Some', 'bad' => 'A lot', 'unknown' => "Don't know"],
    'pc_gaps'         => ['none' => 'No', 'few' => 'Some', 'many' => 'Many', 'unknown' => "Don't know"],
    'pc_outside'      => ['exhaust' => 'Kitchen exhaust', 'dg' => 'DG set', 'garbage' => 'Garbage', 'traffic' => 'Heavy traffic',
        'none' => 'None of these', 'unknown' => "Don't know"],                                    // several can be chosen
    'pc_permission'   => ['not_needed' => 'Not needed', 'have' => 'We have it', 'need_check' => 'Need to check', 'unknown' => "Don't know"],
    'pc_rooms'        => ['1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6', '7' => '7', '8' => '8', '9' => '9', '10' => '10'],
    'pc_vent_point'   => [
        'openable' => 'Openable window',
        'fixed'    => 'Fixed glass',
        'grill'    => 'Grill or ventilator',
        'balcony'  => 'Balcony',
        'wall'     => 'Only an outside wall',
        'unknown'  => "Don't know",
    ],
    'pc_glass'        => ['normal' => 'Normal', 'toughened' => 'Toughened', 'unknown' => "Don't know"],
    'pc_yes_no_dk'    => ['yes' => 'Yes', 'no' => 'No', 'unknown' => "Don't know"],
    'pc_socket'       => ['lt2' => 'Under 2 m', '2to5' => '2 to 5 m', 'gt5' => 'Over 5 m', 'unknown' => "Don't know"],
    'pc_photo_slot'   => [
        'window_inside' => 'Window / balcony from inside',
        'outside_view'  => 'View outside from it',
        'socket'        => 'Nearest power socket',
        'measure'       => 'Opening with a measuring tape',
        'facade'        => 'Building front where the unit would show',
        'floor_plan'    => 'Floor plan (photo or screenshot)',
    ],
    'pc_outcome'      => [
        'visit_client'       => 'Visit: client requested',
        'visit_insufficient' => 'Visit: information insufficient',
        'visit_technical'    => 'Visit: technical',
        'staff_review'       => 'Staff review',
        'remote_ok'          => 'Remote OK',
    ],
    // F18 AI photo check. 'ai_issue' texts are the tips shown to the customer.
    'ai_verdict' => ['ok' => 'OK', 'retake' => 'Retake', 'doubt' => 'Does not match the answers',
        'error' => 'Not checked (error)', 'pending' => 'Waiting to be checked'],
    'ai_issue' => [
        'too_small'          => 'The photo is too small. Use your camera and send the original photo.',
        'too_dark'           => 'The photo is too dark. Switch on the lights or take it in daylight.',
        'blurry'             => 'The photo is blurred. Hold the phone still and tap to focus.',
        'subject_cut_off'    => 'Part of it is cut off. Step back so the whole thing is visible.',
        'not_window'         => 'We cannot see the window or balcony. Please photograph it from inside.',
        'socket_not_visible' => 'We cannot see the power socket. Please photograph the socket and the wall.',
        'wrong_subject'      => 'This does not look like the photo asked for. Please check the example.',
    ],
    'pc_status'     =>['new' => 'New', 'reviewed' => 'Reviewed', 'converted' => 'Converted', 'closed' => 'Closed'],
];
