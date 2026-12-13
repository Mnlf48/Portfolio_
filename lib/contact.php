<?php

declare(strict_types=1);

namespace Portfolio;

use PDO;

const CONTACT_INFO_COLUMNS = 'intro, email, phone, location, github_url, linkedin_url';
const CONTACT_MESSAGE_COLUMNS = 'id, first_name, last_name, email, number, concern, status, created_at';
const MESSAGE_STATUSES = ['new', 'read', 'replied'];

function contactText(mixed $value, int $maxLength, string $label, bool $required = true): string
{
    if (!is_string($value) || mb_strlen($value, 'UTF-8') > $maxLength || str_contains($value, "\0")) {
        throw new ApiError("$label must be text of at most $maxLength characters.", 422);
    }
    $trimmed = trim($value);
    if ($required && $trimmed === '') {
        throw new ApiError("$label is required.", 422);
    }
    return $trimmed;
}

function contactEmailValue(mixed $value, string $label = 'Email'): string
{
    $email = contactText($value, 255, $label, true);
    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        throw new ApiError("$label must be a valid email address.", 422);
    }
    return $email;
}

function contactUrlValue(mixed $value, string $label): string
{
    $url = contactText($value, 2048, $label, false);
    if ($url === '') {
        return '';
    }
    $parts = parse_url($url);
    if (filter_var($url, FILTER_VALIDATE_URL) === false
        || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
        || isset($parts['user']) || isset($parts['pass'])) {
        throw new ApiError("$label must be an HTTP or HTTPS URL.", 422);
    }
    return $url;
}

function defaultContactInfo(): array
{
    return [
        'intro' => "I'm always interested in hearing about new opportunities and projects. Whether you have a question or want to discuss OJT opportunities, feel free to reach out.",
        'email' => 'ae202402928@wmsu.edu.ph',
        'phone' => '+63-928-483-3746',
        'location' => 'St. Ignatius Subdivision, Cotabato Rd, Brgy Tetuan, Zamboanga City',
        'github_url' => 'https://github.com/Mnlf48',
        'linkedin_url' => 'https://www.linkedin.com/in/andie-entong-b270643a8/',
    ];
}

function getContactInfo(PDO $database): array
{
    $row = $database->query('SELECT ' . CONTACT_INFO_COLUMNS . ' FROM contact_info WHERE id = 1')->fetch();
    return $row === false ? defaultContactInfo() : $row;
}

function updateContactInfo(PDO $database, \stdClass $input): array
{
    $current = getContactInfo($database);
    $fields = [
        'intro' => contactText(property_exists($input, 'intro') ? $input->intro : $current['intro'], 1000, 'Intro', true),
        'email' => contactEmailValue(property_exists($input, 'email') ? $input->email : $current['email']),
        'phone' => contactText(property_exists($input, 'phone') ? $input->phone : $current['phone'], 40, 'Phone', true),
        'location' => contactText(property_exists($input, 'location') ? $input->location : $current['location'], 255, 'Location', true),
        'github_url' => contactUrlValue(property_exists($input, 'github_url') ? $input->github_url : $current['github_url'], 'GitHub URL'),
        'linkedin_url' => contactUrlValue(property_exists($input, 'linkedin_url') ? $input->linkedin_url : $current['linkedin_url'], 'LinkedIn URL'),
    ];

    $exists = $database->query('SELECT 1 FROM contact_info WHERE id = 1')->fetchColumn();
    if ($exists) {
        $query = $database->prepare(
            'UPDATE contact_info SET intro = :intro, email = :email, phone = :phone,
            location = :location, github_url = :github_url, linkedin_url = :linkedin_url WHERE id = 1'
        );
        $query->execute($fields);
    } else {
        $query = $database->prepare(
            'INSERT INTO contact_info (id, intro, email, phone, location, github_url, linkedin_url)
            VALUES (1, :intro, :email, :phone, :location, :github_url, :linkedin_url)'
        );
        $query->execute($fields);
    }

    return getContactInfo($database);
}

function formatMessage(array $record): array
{
    $record['id'] = (int) $record['id'];
    return $record;
}

function listMessages(PDO $database): array
{
    $rows = $database->query('SELECT ' . CONTACT_MESSAGE_COLUMNS . ' FROM contact_messages ORDER BY id DESC')->fetchAll();
    return array_map(formatMessage(...), $rows);
}

function findMessage(PDO $database, int $id): ?array
{
    $query = $database->prepare('SELECT ' . CONTACT_MESSAGE_COLUMNS . ' FROM contact_messages WHERE id = :id');
    $query->execute(['id' => $id]);
    $record = $query->fetch();
    return $record === false ? null : formatMessage($record);
}

function createMessage(PDO $database, \stdClass $input): array
{
    $fields = [
        'first_name' => contactText(property_exists($input, 'first_name') ? $input->first_name : '', 80, 'First name', true),
        'last_name' => contactText(property_exists($input, 'last_name') ? $input->last_name : '', 80, 'Last name', true),
        'email' => contactEmailValue(property_exists($input, 'email') ? $input->email : ''),
        'number' => contactText(property_exists($input, 'number') ? $input->number : '', 40, 'Number', true),
        'concern' => contactText(property_exists($input, 'concern') ? $input->concern : '', 4000, 'Concern', true),
        'status' => 'new',
        'created_at' => gmdate('c'),
    ];

    $isPostgres = $database->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
    $returning = $isPostgres ? ' RETURNING id' : '';
    $query = $database->prepare(
        'INSERT INTO contact_messages (first_name, last_name, email, number, concern, status, created_at)
        VALUES (:first_name, :last_name, :email, :number, :concern, :status, :created_at)' . $returning
    );
    $query->execute($fields);
    $fields['id'] = $isPostgres ? $query->fetchColumn() : $database->lastInsertId();
    return formatMessage($fields);
}

function updateMessage(PDO $database, int $id, \stdClass $input): ?array
{
    $existing = findMessage($database, $id);
    if ($existing === null) {
        return null;
    }

    $status = property_exists($input, 'status') ? $input->status : $existing['status'];
    if (!is_string($status) || !in_array($status, MESSAGE_STATUSES, true)) {
        throw new ApiError('Status must be new, read, or replied.', 422);
    }

    $fields = [
        'id' => $id,
        'first_name' => contactText(property_exists($input, 'first_name') ? $input->first_name : $existing['first_name'], 80, 'First name', true),
        'last_name' => contactText(property_exists($input, 'last_name') ? $input->last_name : $existing['last_name'], 80, 'Last name', true),
        'email' => contactEmailValue(property_exists($input, 'email') ? $input->email : $existing['email']),
        'number' => contactText(property_exists($input, 'number') ? $input->number : $existing['number'], 40, 'Number', true),
        'concern' => contactText(property_exists($input, 'concern') ? $input->concern : $existing['concern'], 4000, 'Concern', true),
        'status' => $status,
    ];

    $query = $database->prepare(
        'UPDATE contact_messages SET first_name = :first_name, last_name = :last_name,
        email = :email, number = :number, concern = :concern, status = :status WHERE id = :id'
    );
    $query->execute($fields);
    return findMessage($database, $id);
}

function deleteMessage(PDO $database, int $id): bool
{
    $query = $database->prepare('DELETE FROM contact_messages WHERE id = :id');
    $query->execute(['id' => $id]);
    return $query->rowCount() === 1;
}
