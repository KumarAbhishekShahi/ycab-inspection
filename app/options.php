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

    'roles' => ['admin' => 'Admin', 'engineer' => 'Engineer', 'office' => 'Office'],
];
