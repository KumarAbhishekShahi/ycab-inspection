<?php
declare(strict_types=1);

/* F18: AI provider interface and factory. */

/** A provider throws this when it did not answer in time, so the worker can try later. */
class AiTimeout extends RuntimeException
{
}

interface AiProvider
{
    public function name(): string;

    public function model(): string;

    /**
     * $request holds the slot and the listed answers only. $seq numbers the job (used by the fake).
     * Returns the model's text, expected to be JSON. Throws on failure.
     */
    public function analyze(string $jpeg, array $request, int $seq, int $timeout): string;
}

/**
 * The provider named in ai.provider, or null when the check is off. A real adapter is the file
 * app/ai/<name>_provider.php with class <Name>Provider, so switching needs only config.
 */
function ai_provider(): ?AiProvider
{
    $name = (string) config('ai.provider', 'fake');
    if ($name === 'off') {
        return null;
    }
    $file = __DIR__ . "/{$name}_provider.php";
    if (!preg_match('/^[a-z]+$/D', $name) || !is_file($file)) {
        error_log("ai_provider: no adapter for ai.provider '$name'; the photo check is off");
        return null;
    }
    require_once $file;
    $class = ucfirst($name) . 'Provider';
    return new $class();
}
