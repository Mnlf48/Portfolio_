<?php

declare(strict_types=1);

namespace Portfolio;

use PDO;

require_once __DIR__ . '/projects.php';

function defaultSiteProfile(): array
{
    return [
        'image_url' => 'assets/andie-entong.jpg',
        'hero_greeting' => 'Hi, I’m',
        'hero_first_name' => 'Andie',
        'hero_last_name' => 'Entong',
        'hero_role' => 'I’m a junior developer and computer science student at Western Mindanao State University. I build web and Android projects and am looking for on-the-job training in software development.',
        'hero_primary_label' => 'View Projects',
        'hero_secondary_label' => 'About Me',
        'facebook_url' => 'https://www.facebook.com/andieadrian.entong.9/',
        'about_heading' => 'About Me',
        'about_name' => 'Andie Entong',
        'about_role_1' => 'Junior Developer',
        'about_role_2' => '3rd Year',
        'about_bio_1' => 'I’m Andie Entong, a computer science student and junior web developer. At ITMonsters Production Co., I combine full-stack web development and database management with business operations.',
        'about_bio_2' => 'I’ve used HTML, CSS, JavaScript, PHP, and MySQL in academic and professional projects. I work with teams to coordinate projects and solve problems as they come up.',
        'about_bio_3' => 'I am currently seeking an OJT / internship opportunity in software or web development where I can apply my full-stack skills, collaborate with engineers, and build real-world systems.',
    ];
}

function siteProfileInput(\stdClass $input, array $existing = []): array
{
    $defaults = array_merge(defaultSiteProfile(), $existing);

    $rawImage = property_exists($input, 'image_url') ? $input->image_url : $defaults['image_url'];
    $imageUrl = projectImageUrl($rawImage);
    if ($imageUrl === '') {
        $imageUrl = $defaults['image_url'];
    }

    $heroGreeting = projectText(property_exists($input, 'hero_greeting') ? $input->hero_greeting : $defaults['hero_greeting'], 80, 'Hero greeting');
    $heroFirstName = projectText(property_exists($input, 'hero_first_name') ? $input->hero_first_name : $defaults['hero_first_name'], 80, 'Hero first name');
    $heroLastName = projectText(property_exists($input, 'hero_last_name') ? $input->hero_last_name : $defaults['hero_last_name'], 80, 'Hero last name');
    $heroRole = projectText(property_exists($input, 'hero_role') ? $input->hero_role : $defaults['hero_role'], 1000, 'Hero bio');
    $heroPrimaryLabel = projectText(property_exists($input, 'hero_primary_label') ? $input->hero_primary_label : $defaults['hero_primary_label'], 60, 'Hero primary button label');
    $heroSecondaryLabel = projectText(property_exists($input, 'hero_secondary_label') ? $input->hero_secondary_label : $defaults['hero_secondary_label'], 60, 'Hero secondary button label');
    $facebookUrl = projectUrl(property_exists($input, 'facebook_url') ? $input->facebook_url : $defaults['facebook_url'], 'Facebook URL');
    $aboutHeading = projectText(property_exists($input, 'about_heading') ? $input->about_heading : $defaults['about_heading'], 80, 'About heading');
    $aboutName = projectText(property_exists($input, 'about_name') ? $input->about_name : $defaults['about_name'], 120, 'About display name');
    $aboutRole1 = projectText(property_exists($input, 'about_role_1') ? $input->about_role_1 : $defaults['about_role_1'], 80, 'Primary role label');
    $aboutRole2 = projectText(property_exists($input, 'about_role_2') ? $input->about_role_2 : $defaults['about_role_2'], 80, 'Secondary role label');
    $aboutBio1 = projectText(property_exists($input, 'about_bio_1') ? $input->about_bio_1 : $defaults['about_bio_1'], 2000, 'About paragraph 1');
    $aboutBio2 = projectText(property_exists($input, 'about_bio_2') ? $input->about_bio_2 : $defaults['about_bio_2'], 2000, 'About paragraph 2');
    $aboutBio3 = projectText(property_exists($input, 'about_bio_3') ? $input->about_bio_3 : $defaults['about_bio_3'], 2000, 'About paragraph 3');

    if ($heroFirstName === '' || $heroRole === '' || $aboutHeading === '' || $aboutName === '' || $aboutRole1 === '' || $aboutBio1 === '') {
        throw new ApiError('Hero first name, Hero bio, About heading, display name, primary role, and first paragraph are required.', 422);
    }

    return [
        'image_url' => $imageUrl,
        'hero_greeting' => $heroGreeting,
        'hero_first_name' => $heroFirstName,
        'hero_last_name' => $heroLastName,
        'hero_role' => $heroRole,
        'hero_primary_label' => $heroPrimaryLabel ?: 'View Projects',
        'hero_secondary_label' => $heroSecondaryLabel ?: 'About Me',
        'facebook_url' => $facebookUrl,
        'about_heading' => $aboutHeading,
        'about_name' => $aboutName,
        'about_role_1' => $aboutRole1,
        'about_role_2' => $aboutRole2,
        'about_bio_1' => $aboutBio1,
        'about_bio_2' => $aboutBio2,
        'about_bio_3' => $aboutBio3,
    ];
}

function getSiteProfile(PDO $database): array
{
    $row = $database->query(
        'SELECT image_url, hero_greeting, hero_first_name, hero_last_name, hero_role,
        hero_primary_label, hero_secondary_label, facebook_url,
        about_heading, about_name, about_role_1, about_role_2, about_bio_1, about_bio_2, about_bio_3
        FROM site_profile WHERE id = 1'
    )->fetch();

    $defaults = defaultSiteProfile();
    if ($row === false) {
        return $defaults;
    }

    foreach ($defaults as $key => $defaultValue) {
        if (!isset($row[$key]) || $row[$key] === null || ($row[$key] === '' && !in_array($key, ['about_role_2', 'about_bio_2', 'about_bio_3', 'facebook_url', 'hero_last_name', 'hero_greeting'], true))) {
            $row[$key] = $defaultValue;
        }
    }
    $row['facebook_url'] = (string) ($row['facebook_url'] ?? '');
    $row['hero_greeting'] = (string) ($row['hero_greeting'] ?? '');
    $row['hero_last_name'] = (string) ($row['hero_last_name'] ?? '');
    $row['about_role_2'] = (string) ($row['about_role_2'] ?? '');
    $row['about_bio_2'] = (string) ($row['about_bio_2'] ?? '');
    $row['about_bio_3'] = (string) ($row['about_bio_3'] ?? '');
    return $row;
}

function updateSiteProfile(PDO $database, array $fields): array
{
    $fields['id'] = 1;
    $existing = $database->query('SELECT 1 FROM site_profile WHERE id = 1')->fetchColumn();

    if ($existing) {
        $query = $database->prepare(
            'UPDATE site_profile SET
                image_url = :image_url,
                hero_greeting = :hero_greeting,
                hero_first_name = :hero_first_name,
                hero_last_name = :hero_last_name,
                hero_role = :hero_role,
                hero_primary_label = :hero_primary_label,
                hero_secondary_label = :hero_secondary_label,
                facebook_url = :facebook_url,
                about_heading = :about_heading,
                about_name = :about_name,
                about_role_1 = :about_role_1,
                about_role_2 = :about_role_2,
                about_bio_1 = :about_bio_1,
                about_bio_2 = :about_bio_2,
                about_bio_3 = :about_bio_3
            WHERE id = :id'
        );
    } else {
        $query = $database->prepare(
            'INSERT INTO site_profile (
                id, image_url, hero_greeting, hero_first_name, hero_last_name, hero_role,
                hero_primary_label, hero_secondary_label, facebook_url,
                about_heading, about_name, about_role_1, about_role_2, about_bio_1, about_bio_2, about_bio_3
            ) VALUES (
                :id, :image_url, :hero_greeting, :hero_first_name, :hero_last_name, :hero_role,
                :hero_primary_label, :hero_secondary_label, :facebook_url,
                :about_heading, :about_name, :about_role_1, :about_role_2, :about_bio_1, :about_bio_2, :about_bio_3
            )'
        );
    }

    $query->execute($fields);
    return getSiteProfile($database);
}
