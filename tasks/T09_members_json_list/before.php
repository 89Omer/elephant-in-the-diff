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
    $active = [];
    foreach ($members as $member) {
        if ($member['status'] === 'active') {
            $active[] = ['id' => $member['id'], 'name' => $member['name']];
        }
    }

    return json_encode(['members' => $active], JSON_THROW_ON_ERROR);
}
