<?php

declare(strict_types=1);

require dirname(__DIR__, 2).'/vendor/autoload.php';

use App\Kernel;

$kernel = new Kernel('test', false);
$kernel->boot();

try {
    $connection = $kernel->getContainer()->get('doctrine')->getConnection();

    $connection->insert('student_profile', [
        'first_name' => 'Legacy',
        'last_name' => 'Student',
        'email' => 'Legacy.Student@Example.com',
        'phone' => '555000123',
        'address' => '10 Example Street',
        'city' => 'Tunis',
        'university' => 'TEK-UP',
        'field_of_study' => 'Cybersecurity',
        'study_level' => 'Engineering',
        'bio' => 'Legacy profile data must survive the account migration.',
        'photo_path' => null,
        'cv_path' => null,
        'created_at' => '2026-12-20 10:00:00',
        'updated_at' => '2026-12-20 10:00:00',
    ]);

    $profileId = (int) $connection->lastInsertId();
    $connection->insert('notification', [
        'message' => 'Legacy notification',
        'is_read' => 0,
        'created_at' => '2026-12-20 10:05:00',
        'recipient_id' => $profileId,
    ]);

    fwrite(STDOUT, sprintf("Seeded legacy student profile %d and its notification.\n", $profileId));
} finally {
    $kernel->shutdown();
}
