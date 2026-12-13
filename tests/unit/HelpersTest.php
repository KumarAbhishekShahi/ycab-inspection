<?php
declare(strict_types=1);
// Unit tests for app/lib/helpers.php (no DB needed).

test('e() escapes HTML and quotes', function () {
    assert_same('&lt;script&gt;alert(&#039;x&#039;)&lt;/script&gt;', e("<script>alert('x')</script>"));
});

test('e() handles null and numbers', function () {
    assert_same('', e(null));
    assert_same('42', e(42));
});

test('option_label() returns label for a known code', function () {
    assert_same('Modern', option_label('building_type', 'modern'));
});

test('option_label() returns "Not captured" for empty values', function () {
    assert_same('Not captured', option_label('building_type', null));
    assert_same('Not captured', option_label('building_type', ''));
});

test('option_label() falls back to the raw code for unknown codes', function () {
    assert_same('retired_code', option_label('building_type', 'retired_code'));
});

test('option_label() reads labels of materials (array items)', function () {
    $first = array_key_first(options('materials'));
    assert_same(options('materials')[$first]['label'], option_label('materials', $first));
});

test('fmt_datetime() uses report format, never a silent 12:00 am', function () {
    assert_same('23 Nov 2026, 12:48 pm', fmt_datetime('2026-11-23 12:48:00'));
    assert_same('Not captured', fmt_datetime(null));
});
