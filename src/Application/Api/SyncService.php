<?php

declare(strict_types=1);

namespace SmartCircle\Application\Api;

use SmartCircle\Data\Repositories\ApiRepository;

/**
 * Sends a device only what changed since last time. The site remembers a fingerprint of everything each device has, so it
 * also notices what the device may no longer have: a topic that closed again comes back as "removed" or as locked, whatever the
 * reason was. That keeps the honesty rule true on devices without a clock or a log of changes.
 */
final class SyncService
{
    private const MOST_CLIENTS = 10;

    public function __construct(private readonly ApiRepository $repo)
    {
    }

    public static function validClient(string $client): bool
    {
        return preg_match('/^[A-Za-z0-9-]{8,40}$/', $client) === 1;
    }

    /**
     * @param array<string, list<array<string, mixed>>> $now collection => items, each with an "id"
     * @return array{cursor: string, full: bool, changed: array<string, list<array<string, mixed>>>, removed: array<string, list<int|string>>}
     */
    public function changes(int $userId, string $client, string $cursor, array $now): array
    {
        $row = $this->repo->syncState($userId, $client);
        $had = match (true) {
            $row === null || $cursor === '' => null,
            hash_equals((string) $row['cursor_id'], $cursor) => (string) $row['state'],
            $row['previous_cursor'] !== null && hash_equals((string) $row['previous_cursor'], $cursor) => (string) $row['previous_state'],
            default => null,
        };
        $state = self::state($now);
        $diff = self::diff($had === null ? [] : (array) json_decode($had, true), $state, $now);
        if ($had !== null && $diff['changed'] === [] && $diff['removed'] === []) {
            return ['cursor' => $cursor, 'full' => false] + $diff;
        }
        $next = bin2hex(random_bytes(16));
        $this->repo->saveSyncState($userId, $client, $next, (string) json_encode($state), $had === null ? null : $cursor, $had);
        $this->repo->keepNewestStates($userId, self::MOST_CLIENTS);

        return ['cursor' => $next, 'full' => $had === null] + $diff;
    }

    /** Pure. @param array<string, list<array<string, mixed>>> $items @return array<string, array<int|string, string>> */
    public static function state(array $items): array
    {
        $out = [];
        foreach ($items as $name => $list) {
            $out[$name] = [];
            foreach ($list as $i) {
                $out[$name][$i['id']] = substr(hash('sha256', (string) json_encode($i)), 0, 12);
            }
        }

        return $out;
    }

    /**
     * Pure.
     * @param array<string, array<int|string, string>> $had
     * @param array<string, array<int|string, string>> $has
     * @param array<string, list<array<string, mixed>>> $items
     * @return array{changed: array<string, list<array<string, mixed>>>, removed: array<string, list<int|string>>}
     */
    public static function diff(array $had, array $has, array $items): array
    {
        $changed = $removed = [];
        foreach ($items as $name => $list) {
            $new = array_values(array_filter($list, static fn (array $i): bool => ($had[$name][$i['id']] ?? null) !== $has[$name][$i['id']]));
            if ($new !== []) {
                $changed[$name] = $new;
            }
        }
        foreach ($had as $name => $ids) {
            $gone = array_keys(array_diff_key($ids, $has[$name] ?? []));
            if ($gone !== []) {
                $removed[$name] = $gone;
            }
        }

        return ['changed' => $changed, 'removed' => $removed];
    }
}
