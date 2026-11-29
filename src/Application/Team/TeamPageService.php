<?php

declare(strict_types=1);

namespace SmartCircle\Application\Team;

use SmartCircle\Data\Repositories\TeamPageRepository;
use SmartCircle\Support\NameTags;
use SmartCircle\Support\Subjects;

/** The public Team page, and the short introduction members write for it. */
final class TeamPageService
{
    public const BIO_MAX = 600;

    public function __construct(private readonly TeamPageRepository $team)
    {
    }

    /** @return list<array{id: int, name: string, role: string, subjects: list<string>, bio: string, photo: bool, initials: string, founder: bool}> */
    public function members(): array
    {
        return array_map(static function (array $m): array {
            $name = NameTags::values(['full_name' => (string) $m['full_name'], 'title' => $m['honorific']])['title_full_name'];
            $keys = $m['role'] === 'tutor' ? array_keys(Subjects::NAMES) : array_values(array_filter(explode(',', (string) $m['subjects'])));
            $parts = preg_split('/\s+/', trim((string) $m['full_name'])) ?: [];

            return [
                'id' => (int) $m['id'],
                'name' => $name,
                'role' => $m['role'] === 'tutor' ? 'Founder and lead tutor' : 'Volunteer tutor',
                'subjects' => array_map(static fn (string $k): string => Subjects::NAMES[$k] ?? $k, $keys),
                'bio' => trim((string) ($m['bio'] ?? '')),
                'photo' => $m['avatar_at'] !== null,
                'founder' => $m['role'] === 'tutor',
                'initials' => strtoupper(mb_substr($parts[0] ?? '', 0, 1) . mb_substr((string) end($parts), 0, 1)),
            ];
        }, $this->team->members());
    }

    /** @return array{partners: int, schools: int, students: int, guardians: int} */
    public function circle(): array
    {
        return $this->team->circle();
    }

    /** Photos on the public page are only those of people shown there. */
    public function showsPhotoOf(int $userId): bool
    {
        return $this->team->isMember($userId);
    }

    /** @return string|null an error, or null when saved */
    public function saveBio(int $userId, string $bio, bool $show): ?string
    {
        $bio = trim((string) preg_replace('/[ \t]+/', ' ', str_replace("\r\n", "\n", $bio)));
        if (mb_strlen($bio) > self::BIO_MAX) {
            return 'Keep it under ' . self::BIO_MAX . ' characters.';
        }
        $this->team->setBio($userId, $bio === '' ? null : $bio, $show);

        return null;
    }
}
