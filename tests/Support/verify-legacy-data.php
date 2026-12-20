<?php

declare(strict_types=1);

require dirname(__DIR__, 2).'/vendor/autoload.php';

use App\Kernel;

$kernel = new Kernel('test', false);
$kernel->boot();

try {
    $connection = $kernel->getContainer()->get('doctrine')->getConnection();

    $user = $connection->fetchAssociative(
        'SELECT id, email, first_name, last_name, roles, password, user_type FROM app_user WHERE email = ?',
        ['legacy.student@example.com']
    );
    if ($user === false) {
        throw new RuntimeException('Legacy student account was not created.');
    }

    $roles = json_decode((string) $user['roles'], true, 512, JSON_THROW_ON_ERROR);
    if (
        $user['first_name'] !== 'Legacy'
        || $user['last_name'] !== 'Student'
        || $user['user_type'] !== 'user'
        || !in_array('ROLE_STUDENT', $roles, true)
        || strlen((string) $user['password']) < 50
    ) {
        throw new RuntimeException('Legacy student identity or role data was not migrated correctly.');
    }

    $profile = $connection->fetchAssociative(
        'SELECT user_id, phone, address, city, university, field_of_study, study_level, bio, photo_path, cv_path FROM student_profile WHERE user_id = ?',
        [$user['id']]
    );
    if (
        $profile === false
        || (int) $profile['user_id'] !== (int) $user['id']
        || $profile['phone'] !== '555000123'
        || $profile['address'] !== '10 Example Street'
        || $profile['city'] !== 'Tunis'
        || $profile['university'] !== 'TEK-UP'
        || $profile['field_of_study'] !== 'Cybersecurity'
        || $profile['study_level'] !== 'Engineering'
        || $profile['bio'] !== 'Legacy profile data must survive the account migration.'
    ) {
        throw new RuntimeException('Legacy student profile data was not preserved or linked to its User.');
    }

    $notification = $connection->fetchAssociative(
        'SELECT message, recipient_id FROM notification WHERE message = ?',
        ['Legacy notification']
    );
    if ($notification === false || (int) $notification['recipient_id'] !== (int) $user['id']) {
        throw new RuntimeException('Legacy notification was not reassigned to the migrated User.');
    }

    fwrite(STDOUT, "Legacy student, profile and notification migration verified.\n");
} finally {
    $kernel->shutdown();
}
