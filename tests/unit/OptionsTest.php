<?php
declare(strict_types=1);
// app/options.php is the single source of truth for dropdowns and materials (constitution).

test('assessment groups exist with at least 2 options each', function () {
    foreach (['building_type', 'sealing', 'dampness', 'leakages', 'ac_type', 'fresh_air',
              'site_type', 'building', 'outside_air', 'mounting_type'] as $group) {
        assert_true(count(options($group)) >= 2, "group '$group' missing or too small");
    }
});

test('option codes are short lowercase identifiers', function () {
    foreach (options() as $group => $items) {
        foreach (array_keys($items) as $code) {
            assert_true((bool) preg_match('/^[a-z0-9_]{1,30}$/', (string) $code), "bad code '$code' in '$group'");
        }
    }
});

test('every material has label, unit and has_size', function () {
    foreach (options('materials') as $code => $m) {
        assert_true(is_array($m) && isset($m['label'], $m['unit']) && array_key_exists('has_size', $m),
            "material '$code' incomplete");
        assert_true(in_array($m['unit'], ['m', 'ft', 'nos'], true), "material '$code' has unknown unit");
    }
});

test('client-spec values are present', function () {
    assert_same('FCU', option_label('ac_type', 'fcu'));
    assert_same('Ceiling Mounted with Trap Door', option_label('mounting_type', 'ceiling_trapdoor'));
    assert_same('Chemical', option_label('outside_air', 'chemical'));
});
