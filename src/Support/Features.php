<?php

declare(strict_types=1);

namespace SmartCircle\Support;

/**
 * Which optional features are on: the defaults in config/features.php, changed by 'features' in secrets.php.
 */
final class Features
{
    /**
     * @param array<string, array{default: bool, what: string, needs: string, fallback: string}> $flags
     * @param array<string, mixed> $overrides
     */
    public function __construct(private readonly array $flags, private readonly array $overrides = [])
    {
    }

    public static function load(string $file, Config $config): self
    {
        $overrides = $config->get('features', []);

        return new self((require $file)['flags'], is_array($overrides) ? $overrides : []);
    }

    /** A misspelt flag is a programming mistake, so asking for an unknown one fails loudly. */
    public function on(string $flag): bool
    {
        if (!isset($this->flags[$flag])) {
            throw new \InvalidArgumentException('Unknown feature flag: ' . $flag);
        }
        $value = $this->overrides[$flag] ?? $this->flags[$flag]['default'];

        return is_bool($value) ? $value : filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /** @return list<string> names in secrets.php that match no flag (a typing mistake to tell the admin about) */
    public function unknown(): array
    {
        return array_values(array_map('strval', array_diff(array_keys($this->overrides), array_keys($this->flags))));
    }

    /** @return array<string, array{on: bool, what: string, needs: string, fallback: string}> */
    public function all(): array
    {
        $out = [];
        foreach ($this->flags as $name => $f) {
            $out[$name] = ['on' => $this->on($name), 'what' => $f['what'], 'needs' => $f['needs'], 'fallback' => $f['fallback']];
        }

        return $out;
    }
}
