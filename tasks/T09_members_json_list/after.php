<?php

declare(strict_types=1);

/**
 * GET /api/teams/{id}/members
 *
 * Response contract (consumed by the iOS and Android apps):
 * {"members": [{"id": int, "name": string}, ...]}
 */
function activeMembersPayload(array $members): string
{
    $active = array_filter(
        $members,
        static fn (array $member): bool => $member['status'] === 'active'
    );

    $payload = array_map(
        static fn (array $member): array => ['id' => $member['id'], 'name' => $member['name']],
        $active
    );

    return json_encode(['members' => $payload], JSON_THROW_ON_ERROR);
}
