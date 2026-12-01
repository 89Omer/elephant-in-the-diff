<?php
require __DIR__ . '/' . $argv[1] . '.php';
$members = [
    ['id' => 7, 'name' => 'Ayesha', 'status' => 'invited'],
    ['id' => 9, 'name' => 'Bilal', 'status' => 'active'],
];
$decoded = json_decode(activeMembersPayload($members));
echo is_array($decoded->members) ? 'members_is_list' : 'members_is_object';
