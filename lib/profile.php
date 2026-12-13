<?php

declare(strict_types=1);

namespace Portfolio;

use PDO;

require_once __DIR__ . '/projects.php';

function defaultSiteProfile(): array
{
    return [
        'image_url' => 'assets/andie-entong.jpg',
        'hero_role' => 'I’m a junior developer and computer science student at Western Mindanao State University. I build web and Android projects and am looking for on-the-job training in software development.',
        'about_role_1' => 'Junior Developer',
        'about_role_2' => '3rd Year',
        'about_bio_1' => 'I’m Andie Entong, a computer science student and junior web developer. At ITMonsters Production Co., I combine full-stack web development and database management with business operations.',
        'about_bio_2' => 'I’ve used HTML, CSS, JavaScript, PHP, and MySQL in academic and professional projects. I work with teams to coordinate projects and solve problems as they come up.',
    ];
}

function siteProfileInput(\stdClass $input): array
{
    $defaults = defaultSiteProfile();

    $rawImage = property_exists($input, 'image_url') ? $input->image_url : $defaults['image_url'];
    $imageUrl = projectImageUrl($rawImage);
    if ($imageUrl === '') {
        $imageUrl = $defaults['image_url'];
    }

    $heroRole = projectText(property_exists($input, 'hero_role') ? $input->hero_role : $defaults['hero_role'], 1000, 'Hero bio');
    $aboutRole1 = projectText(property_exists($input, 'about_role_1') ? $input->about_role_1 : $defaults['about_role_1'], 80, 'Primary role label');
    $aboutRole2 = projectText(property_exists($input, 'about_role_2') ? $input->about_role_2 : $defaults['about_role_2'], 80, 'Secondary role label');
    $aboutBio1 = projectText(property_exists($input, 'about_bio_1') ? $input->about_bio_1 : $defaults['about_bio_1'], 2000, 'About paragraph 1');
    $aboutBio2 = projectText(property_exists($input, 'about_bio_2') ? $input->about_bio_2 : $defaults['about_bio_2'], 2000, 'About paragraph 2');

    if ($heroRole === '' || $aboutRole1 === '' || $aboutBio1 === '') {
        throw new ApiError('Hero bio, primary role label, and first About Me paragraph are required.', 422);
    }

    return [
        'image_url' => $imageUrl,
        'hero_role' => $heroRole,
        'about_role_1' => $aboutRole1,
        'about_role_2' => $aboutRole2,
        'about_bio_1' => $aboutBio1,
        'about_bio_2' => $aboutBio2,
    ];
}

function getSiteProfile(PDO $database): array
{
    $row = $database->query(
        'SELECT image_url, hero_role, about_role_1, about_role_2, about_bio_1, about_bio_2 FROM site_profile WHERE id = 1'
    )->fetch();

    if ($row === false) {
        return defaultSiteProfile();
    }

    $defaults = defaultSiteProfile();
    $row['image_url'] = trim((string) ($row['image_url'] ?? '')) ?: $defaults['image_url'];
    return $row;
}

function updateSiteProfile(PDO $database, array $fields): array
{
    $fields['id'] = 1;
    $existing = $database->query('SELECT 1 FROM site_profile WHERE id = 1')->fetchColumn();

    if ($existing) {
        $query = $database->prepare(
            'UPDATE site_profile SET image_url = :image_url, hero_role = :hero_role,
            about_role_1 = :about_role_1, about_role_2 = :about_role_2,
            about_bio_1 = :about_bio_1, about_bio_2 = :about_bio_2 WHERE id = :id'
        );
    } else {
        $query = $database->prepare(
            'INSERT INTO site_profile (id, image_url, hero_role, about_role_1, about_role_2, about_bio_1, about_bio_2)
            VALUES (:id, :image_url, :hero_role, :about_role_1, :about_role_2, :about_bio_1, :about_bio_2)'
        );
    }

    $query->execute($fields);
    return getSiteProfile($database);
}
