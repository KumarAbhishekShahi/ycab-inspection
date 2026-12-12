<?php
declare(strict_types=1);

/* F18: deterministic stand-in for a real model. No network; nothing leaves the server. */

class FakeProvider implements AiProvider
{
    private const VENT = ['openable' => 'openable_window', 'fixed' => 'fixed_glass', 'grill' => 'grill',
        'balcony' => 'balcony', 'wall' => 'wall'];

    public function name(): string
    {
        return 'fake';
    }

    public function model(): string
    {
        return 'fake-' . config('ai.fake_scenario', 'all_ok');
    }

    public function analyze(string $jpeg, array $request, int $seq, int $timeout): string
    {
        // Test fixtures: sha1 of the image sent => canned reply.
        $map = APP_ROOT . '/tests/fixtures/ai_fake_map.json';
        $canned = is_file($map) ? (json_decode((string) file_get_contents($map), true)[sha1($jpeg)] ?? null) : null;
        if ($canned !== null) {
            return is_string($canned) ? $canned : (string) json_encode($canned);
        }

        $scenario = (string) config('ai.fake_scenario', 'all_ok');
        if ($scenario === 'error') {
            throw new RuntimeException('Fake provider error scenario.');
        }
        $answer = (string) ($request['answers']['vent_point'] ?? '');
        $reply = [
            'slot_match' => 'yes', 'usable' => true, 'issues' => [],
            'observed' => ['vent_point' => self::VENT[$answer] ?? 'unknown', 'glass_hint' => 'unknown',
                'outside_hazard' => 'unknown', 'tape_visible' => false],
            'contradictions' => [], 'confidence' => 0.95, 'client_tip' => '',
        ];
        if ($scenario === 'insufficient' && $seq % 2 === 0) {
            $reply['usable'] = false;
            $reply['issues'] = ['subject_cut_off'];
        }
        if ($scenario === 'contradiction' && ($request['slot'] ?? '') === 'window_inside') {
            $reply['observed']['vent_point'] = 'fixed_glass';
            if ($answer !== 'fixed') {
                $reply['contradictions'][] = ['field' => 'vent_point', 'answer' => self::VENT[$answer] ?? 'unknown',
                    'observed' => 'fixed_glass', 'confidence' => 0.8];
            }
        }
        return (string) json_encode($reply);
    }
}
