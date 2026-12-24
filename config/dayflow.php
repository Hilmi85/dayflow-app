<?php

$passwordResetAdminIds = array_values(array_unique(array_filter(
    array_map('intval', explode(',', (string) env('DAYFLOW_PASSWORD_RESET_ADMIN_IDS', '30001'))),
    static fn (int $id): bool => $id > 0,
)));

return [
    'password_reset_admin_ids' => $passwordResetAdminIds,
];
