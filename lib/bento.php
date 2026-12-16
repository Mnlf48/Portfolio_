<?php

declare(strict_types=1);

namespace Portfolio;

use PDO;

require_once __DIR__ . '/projects.php';

const BENTO_SECTIONS = ['experience', 'certification', 'goal', 'gallery'];
const BENTO_COLUMNS = 'id, section, title, subtitle, period, media_url, link_url, sort_order, visible';

function bentoSectionInput(mixed $value): string
{
    if (!is_string($value) || !in_array(trim($value), BENTO_SECTIONS, true)) {
        throw new ApiError('Section must be experience, certification, goal, or gallery.', 422);
    }
    return trim($value);
}

function bentoInput(\stdClass $input): array
{
    $section = bentoSectionInput(property_exists($input, 'section') ? $input->section : '');
    $title = projectText(property_exists($input, 'title') ? $input->title : '', 160, 'Title');
    $subtitle = projectText(property_exists($input, 'subtitle') ? $input->subtitle : '', 255, 'Subtitle');
    $period = projectText(property_exists($input, 'period') ? $input->period : '', 40, 'Period / Year');
    $mediaUrl = projectImageUrl(property_exists($input, 'media_url') ? $input->media_url : '');
    $linkUrl = projectUrl(property_exists($input, 'link_url') ? $input->link_url : '', 'Link URL');

    if ($section !== 'gallery' && $title === '') {
        throw new ApiError('Enter a title or statement.', 422);
    }
    if ($section === 'gallery' && $mediaUrl === '') {
        throw new ApiError('Gallery items require an image upload or URL.', 422);
    }

    $sortOrder = property_exists($input, 'sort_order') ? $input->sort_order : 1;
    if (!is_int($sortOrder) && !(is_string($sortOrder) && ctype_digit(trim($sortOrder)))) {
        throw new ApiError('Sort order must be a whole number.', 422);
    }
    $sortOrder = max(0, min(9999, (int) $sortOrder));

    $visible = property_exists($input, 'visible') ? $input->visible : true;
    if (!is_bool($visible)) {
        throw new ApiError('visible must be true or false.', 422);
    }

    return [
        'section' => $section,
        'title' => $title,
        'subtitle' => $subtitle,
        'period' => $period,
        'media_url' => $mediaUrl,
        'link_url' => $linkUrl,
        'sort_order' => $sortOrder,
        'visible' => (int) $visible,
    ];
}

function formatBentoItem(array $record): array
{
    $record['id'] = (int) $record['id'];
    $record['media_url'] = (string) ($record['media_url'] ?? '');
    $record['sort_order'] = (int) $record['sort_order'];
    $record['visible'] = (bool) $record['visible'];
    return $record;
}

function listBentoItems(PDO $database, bool $includeHidden, ?string $section = null): array
{
    $conditions = [];
    $params = [];
    if (!$includeHidden) {
        $conditions[] = 'visible = 1';
    }
    if ($section !== null && $section !== '') {
        $conditions[] = 'section = :section';
        $params['section'] = bentoSectionInput($section);
    }
    $where = $conditions === [] ? '' : (' WHERE ' . implode(' AND ', $conditions));
    $query = $database->prepare(
        'SELECT ' . BENTO_COLUMNS . ' FROM bento_items' . $where . ' ORDER BY section ASC, sort_order ASC, id ASC'
    );
    $query->execute($params);
    return array_map(formatBentoItem(...), $query->fetchAll());
}

function findBentoItem(PDO $database, int $id, bool $includeHidden): ?array
{
    $where = $includeHidden ? '' : ' AND visible = 1';
    $query = $database->prepare('SELECT ' . BENTO_COLUMNS . ' FROM bento_items WHERE id = :id' . $where);
    $query->execute(['id' => $id]);
    $record = $query->fetch();
    return $record === false ? null : formatBentoItem($record);
}

function createBentoItem(PDO $database, array $fields): array
{
    $isPostgres = $database->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
    $returning = $isPostgres ? ' RETURNING id' : '';
    $query = $database->prepare(
        'INSERT INTO bento_items (section, title, subtitle, period, media_url, link_url, sort_order, visible)
        VALUES (:section, :title, :subtitle, :period, :media_url, :link_url, :sort_order, :visible)' . $returning
    );
    $query->execute($fields);
    $fields['id'] = $isPostgres ? $query->fetchColumn() : $database->lastInsertId();
    return formatBentoItem($fields);
}

function updateBentoItem(PDO $database, int $id, array $fields): ?array
{
    $fields['id'] = $id;
    $database->beginTransaction();
    try {
        $query = $database->prepare(
            'UPDATE bento_items SET section = :section, title = :title, subtitle = :subtitle,
            period = :period, media_url = :media_url, link_url = :link_url,
            sort_order = :sort_order, visible = :visible WHERE id = :id'
        );
        $query->execute($fields);
        $item = findBentoItem($database, $id, true);
        $database->commit();
        return $item;
    } catch (\Throwable $error) {
        $database->rollBack();
        throw $error;
    }
}

function deleteBentoItem(PDO $database, int $id): bool
{
    $query = $database->prepare('DELETE FROM bento_items WHERE id = :id');
    $query->execute(['id' => $id]);
    return $query->rowCount() === 1;
}
