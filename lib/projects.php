<?php

declare(strict_types=1);

namespace Portfolio;

use PDO;

const PROJECT_COLUMNS = 'id, title, description, technologies, live_url, source_url, image_url, published';

function projectText(mixed $value, int $length, string $label): string
{
    if (!is_string($value) || mb_strlen($value, 'UTF-8') > $length || str_contains($value, "\0")) {
        throw new ApiError("$label must be text of at most $length characters.", 422);
    }
    return trim($value);
}

function projectUrl(mixed $value, string $label): string
{
    $url = projectText($value, 2048, $label);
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

function projectImageUrl(mixed $value): string
{
    if ($value === null) {
        return '';
    }
    $url = projectText($value, 1500000, 'Project image');
    if ($url === '') {
        return '';
    }
    if (preg_match('/^data:image\/(png|jpeg|jpg|webp|gif);base64,[A-Za-z0-9+\/=]+$/i', $url)) {
        return $url;
    }
    if (preg_match('/^assets\/[A-Za-z0-9._\/-]+$/', $url) && !str_contains($url, '..')) {
        return $url;
    }
    return projectUrl($url, 'Project image URL');
}

function technologyLabel(mixed $value): string
{
    $label = projectText($value, 40, 'Each technology label');
    if (preg_match('/[\r\n]/', $label)) {
        throw new ApiError('Each technology label must fit on one line.', 422);
    }
    return $label;
}

function projectInput(\stdClass $input): array
{
    $title = projectText(property_exists($input, 'title') ? $input->title : '', 120, 'Title');
    if ($title === '') {
        throw new ApiError('Enter a project title.', 422);
    }

    $technologies = property_exists($input, 'technologies') ? $input->technologies : [];
    if (!is_array($technologies) || count($technologies) > 12) {
        throw new ApiError('Technologies must be an array of up to 12 labels.', 422);
    }
    $technologies = array_map(technologyLabel(...), $technologies);
    $technologies = array_values(array_unique(array_filter($technologies, static fn (string $label): bool => $label !== '')));

    $published = property_exists($input, 'published') ? $input->published : false;
    if (!is_bool($published)) {
        throw new ApiError('published must be true or false.', 422);
    }

    return [
        'title' => $title,
        'description' => projectText(property_exists($input, 'description') ? $input->description : '', 4000, 'Description'),
        'technologies' => json_encode($technologies, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        'live_url' => projectUrl(property_exists($input, 'live_url') ? $input->live_url : '', 'Live URL'),
        'source_url' => projectUrl(property_exists($input, 'source_url') ? $input->source_url : '', 'Source URL'),
        'image_url' => projectImageUrl(property_exists($input, 'image_url') ? $input->image_url : ''),
        'published' => (int) $published,
    ];
}

function formatProject(array $record): array
{
    $record['id'] = (int) $record['id'];
    $record['technologies'] = json_decode($record['technologies'], true, 16, JSON_THROW_ON_ERROR);
    $record['image_url'] = (string) ($record['image_url'] ?? '');
    $record['published'] = (bool) $record['published'];
    return $record;
}

function listProjects(PDO $database, bool $includeDrafts): array
{
    $visibility = $includeDrafts ? '' : ' WHERE published = 1';
    $rows = $database->query('SELECT ' . PROJECT_COLUMNS . ' FROM projects' . $visibility . ' ORDER BY id DESC')->fetchAll();
    return array_map(formatProject(...), $rows);
}

function findProject(PDO $database, int $id, bool $includeDrafts): ?array
{
    $visibility = $includeDrafts ? '' : ' AND published = 1';
    $query = $database->prepare('SELECT ' . PROJECT_COLUMNS . ' FROM projects WHERE id = :id' . $visibility);
    $query->execute(['id' => $id]);
    $record = $query->fetch();
    return $record === false ? null : formatProject($record);
}

function createProject(PDO $database, array $fields): array
{
    $isPostgres = $database->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
    $returning = $isPostgres ? ' RETURNING id' : '';
    $query = $database->prepare(
        'INSERT INTO projects (title, description, technologies, live_url, source_url, image_url, published)
        VALUES (:title, :description, :technologies, :live_url, :source_url, :image_url, :published)' . $returning
    );
    $query->execute($fields);
    $fields['id'] = $isPostgres ? $query->fetchColumn() : $database->lastInsertId();
    return formatProject($fields);
}

function updateProject(PDO $database, int $id, array $fields): ?array
{
    $fields['id'] = $id;
    $database->beginTransaction();
    try {
        $query = $database->prepare(
            'UPDATE projects SET title = :title, description = :description,
            technologies = :technologies, live_url = :live_url, source_url = :source_url,
            image_url = :image_url, published = :published WHERE id = :id'
        );
        $query->execute($fields);
        $project = findProject($database, $id, true);
        $database->commit();
        return $project;
    } catch (\Throwable $error) {
        $database->rollBack();
        throw $error;
    }
}

function deleteProject(PDO $database, int $id): bool
{
    $query = $database->prepare('DELETE FROM projects WHERE id = :id');
    $query->execute(['id' => $id]);
    return $query->rowCount() === 1;
}
