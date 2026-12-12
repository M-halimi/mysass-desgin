<?php

$platformAdminEmails = explode(',', (string) env('FORMIQ_ADMIN_EMAILS', ''));

return [
    'platform_emails' => array_values(array_unique(array_filter(array_map(
        static fn (string $email): string => strtolower(trim($email)),
        $platformAdminEmails,
    ), static fn (string $email): bool => $email !== ''))),
];
