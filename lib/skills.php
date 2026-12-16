<?php

declare(strict_types=1);

namespace Portfolio;

use PDO;

require_once __DIR__ . '/projects.php';

const SKILL_COLUMNS = 'id, name, category, icon, sort_order, visible';

function sanitizeSvgMarkup(string $raw): string
{
    $trimmed = trim($raw);
    if (!preg_match('/<svg\b[^>]*>.*<\/svg>/is', $trimmed)) {
        throw new ApiError('Provide valid <svg>...</svg> markup.', 422);
    }

    if (class_exists(\DOMDocument::class)) {
        $doc = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $loaded = $doc->loadXML($trimmed, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if (!$loaded || !$doc->documentElement || strtolower($doc->documentElement->tagName) !== 'svg') {
            throw new ApiError('SVG markup could not be parsed safely.', 422);
        }

        $blockedTags = ['script', 'foreignobject', 'iframe', 'object', 'embed', 'audio', 'video'];
        foreach ($blockedTags as $tag) {
            $nodes = [];
            foreach ($doc->getElementsByTagName($tag) as $node) {
                $nodes[] = $node;
            }
            foreach ($nodes as $node) {
                $node->parentNode?->removeChild($node);
            }
        }

        $xpath = new \DOMXPath($doc);
        foreach ($xpath->query('//*') ?: [] as $element) {
            if (!($element instanceof \DOMElement)) {
                continue;
            }
            $toRemove = [];
            foreach ($element->attributes as $attr) {
                $name = strtolower($attr->nodeName);
                $val = trim($attr->nodeValue);
                if (str_starts_with($name, 'on') || preg_match('/^(javascript|data):/i', $val)) {
                    $toRemove[] = $attr->nodeName;
                } elseif (in_array($name, ['href', 'xlink:href'], true) && str_starts_with(strtolower($val), 'http')) {
                    $toRemove[] = $attr->nodeName;
                }
            }
            foreach ($toRemove as $attrName) {
                $element->removeAttribute($attrName);
            }
        }

        $clean = $doc->saveXML($doc->documentElement);
        if (!is_string($clean) || $clean === '') {
            throw new ApiError('SVG markup could not be sanitized.', 422);
        }
        return 'data:image/svg+xml;base64,' . base64_encode($clean);
    }

    $clean = preg_replace('/<\s*(script|foreignObject|iframe|object|embed)\b[^>]*>.*?<\/\s*\1\s*>/is', '', $trimmed);
    $clean = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', (string) $clean);
    $clean = preg_replace('/\s(?:xlink:)?href\s*=\s*(?:"\s*(?:javascript|data|https?):[^"]*"|\'\s*(?:javascript|data|https?):[^\']*\')/i', '', (string) $clean);
    return 'data:image/svg+xml;base64,' . base64_encode(trim((string) $clean));
}

function skillIconInput(mixed $value): string
{
    $raw = projectText($value, 250000, 'Skill icon');
    if ($raw === '') {
        throw new ApiError('Choose an icon, paste SVG markup, or provide an icon URL.', 422);
    }

    if (preg_match('/^data:image\/svg\+xml;base64,([A-Za-z0-9+\/=]+)$/i', $raw, $m)) {
        $decoded = base64_decode($m[1], true);
        if ($decoded === false) {
            throw new ApiError('Invalid base64 SVG data.', 422);
        }
        return sanitizeSvgMarkup($decoded);
    }

    if (str_contains($raw, '<svg')) {
        return sanitizeSvgMarkup($raw);
    }

    return projectImageUrl($raw);
}

function skillInput(\stdClass $input): array
{
    $name = projectText(property_exists($input, 'name') ? $input->name : '', 80, 'Skill name');
    if ($name === '') {
        throw new ApiError('Enter a skill name.', 422);
    }

    $category = projectText(property_exists($input, 'category') ? $input->category : 'Tools & Platforms', 60, 'Skill category');
    if ($category === '') {
        $category = 'Tools & Platforms';
    }

    $icon = skillIconInput(property_exists($input, 'icon') ? $input->icon : '');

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
        'name' => $name,
        'category' => $category,
        'icon' => $icon,
        'sort_order' => $sortOrder,
        'visible' => (int) $visible,
    ];
}

function formatSkill(array $record): array
{
    $record['id'] = (int) $record['id'];
    $record['category'] = trim((string) ($record['category'] ?? '')) ?: 'Tools & Platforms';
    $record['sort_order'] = (int) $record['sort_order'];
    $record['visible'] = (bool) $record['visible'];
    return $record;
}

function listSkills(PDO $database, bool $includeHidden): array
{
    $where = $includeHidden ? '' : ' WHERE visible = 1';
    $rows = $database->query(
        'SELECT ' . SKILL_COLUMNS . ' FROM skills' . $where . ' ORDER BY sort_order ASC, id ASC'
    )->fetchAll();
    return array_map(formatSkill(...), $rows);
}

function findSkill(PDO $database, int $id, bool $includeHidden): ?array
{
    $where = $includeHidden ? '' : ' AND visible = 1';
    $query = $database->prepare('SELECT ' . SKILL_COLUMNS . ' FROM skills WHERE id = :id' . $where);
    $query->execute(['id' => $id]);
    $record = $query->fetch();
    return $record === false ? null : formatSkill($record);
}

function createSkill(PDO $database, array $fields): array
{
    $isPostgres = $database->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
    $returning = $isPostgres ? ' RETURNING id' : '';
    $query = $database->prepare(
        'INSERT INTO skills (name, category, icon, sort_order, visible) VALUES (:name, :category, :icon, :sort_order, :visible)' . $returning
    );
    $query->execute($fields);
    $fields['id'] = $isPostgres ? $query->fetchColumn() : $database->lastInsertId();
    return formatSkill($fields);
}

function updateSkill(PDO $database, int $id, array $fields): ?array
{
    $fields['id'] = $id;
    $database->beginTransaction();
    try {
        $query = $database->prepare(
            'UPDATE skills SET name = :name, category = :category, icon = :icon, sort_order = :sort_order, visible = :visible WHERE id = :id'
        );
        $query->execute($fields);
        $skill = findSkill($database, $id, true);
        $database->commit();
        return $skill;
    } catch (\Throwable $error) {
        $database->rollBack();
        throw $error;
    }
}

function deleteSkill(PDO $database, int $id): bool
{
    $query = $database->prepare('DELETE FROM skills WHERE id = :id');
    $query->execute(['id' => $id]);
    return $query->rowCount() === 1;
}
