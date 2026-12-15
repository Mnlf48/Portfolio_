<?php

declare(strict_types=1);

namespace Portfolio;

use PDO;

require_once __DIR__ . '/projects.php';

function defaultSiteSettings(): array
{
    return [
        'nav_brand' => 'Portfolio',
        'nav_credit' => 'by Andie Entong',
        'menu_watermark' => 'Portfolio',
        'nav_cta_label' => 'Get in touch',
        'nav_home_label' => 'Home',
        'nav_about_label' => 'About Me',
        'nav_projects_label' => 'Projects',
        'nav_skills_label' => 'Skills',
        'nav_contact_label' => 'Contact Me',
        'footer_brand' => 'Andie Entong',
        'footer_role' => 'Junior Web & Android Developer',
        'footer_tagline' => 'Building clean web & mobile solutions.',
        'footer_detail_1_title' => 'Focus & stack',
        'footer_detail_1_body' => 'Full-stack web and Android development using PHP, JavaScript, React, MySQL, Java, and Kotlin.',
        'footer_detail_2_title' => 'Education & OJT',
        'footer_detail_2_body' => 'BS Computer Science student at Western Mindanao State University, open to OJT and junior software roles.',
        'footer_copyright' => '© ' . gmdate('Y') . ' Andie Entong. All rights reserved.',
    ];
}

function siteSettingsInput(\stdClass $input, array $existing = []): array
{
    $base = array_merge(defaultSiteSettings(), $existing);
    $limits = [
        'nav_brand' => [80, 'Navbar brand', true],
        'nav_credit' => [80, 'Navbar subtitle', false],
        'menu_watermark' => [80, 'Menu watermark text', false],
        'nav_cta_label' => [60, 'Top CTA button label', true],
        'nav_home_label' => [60, 'Home link label', true],
        'nav_about_label' => [60, 'About Me link label', true],
        'nav_projects_label' => [60, 'Projects link label', true],
        'nav_skills_label' => [60, 'Skills link label', true],
        'nav_contact_label' => [60, 'Contact link label', true],
        'footer_brand' => [80, 'Footer brand name', true],
        'footer_role' => [120, 'Footer role text', false],
        'footer_tagline' => [255, 'Footer tagline', false],
        'footer_detail_1_title' => [100, 'Footer detail 1 title', true],
        'footer_detail_1_body' => [1000, 'Footer detail 1 text', true],
        'footer_detail_2_title' => [100, 'Footer detail 2 title', true],
        'footer_detail_2_body' => [1000, 'Footer detail 2 text', true],
        'footer_copyright' => [160, 'Footer copyright text', true],
    ];

    $result = [];
    foreach ($limits as $key => [$maxLen, $label, $required]) {
        $raw = property_exists($input, $key) ? $input->$key : $base[$key];
        $val = projectText($raw, $maxLen, $label);
        if ($required && $val === '') {
            throw new ApiError("$label is required.", 422);
        }
        $result[$key] = $val;
    }

    return $result;
}

function getSiteSettings(PDO $database): array
{
    $row = $database->query(
        'SELECT nav_brand, nav_credit, menu_watermark, nav_cta_label,
        nav_home_label, nav_about_label, nav_projects_label, nav_skills_label, nav_contact_label,
        footer_brand, footer_role, footer_tagline,
        footer_detail_1_title, footer_detail_1_body,
        footer_detail_2_title, footer_detail_2_body, footer_copyright
        FROM site_settings WHERE id = 1'
    )->fetch();

    if ($row === false) {
        return defaultSiteSettings();
    }

    return array_merge(defaultSiteSettings(), $row);
}

function updateSiteSettings(PDO $database, array $fields): array
{
    $fields['id'] = 1;
    $existing = $database->query('SELECT 1 FROM site_settings WHERE id = 1')->fetchColumn();

    if ($existing) {
        $query = $database->prepare(
            'UPDATE site_settings SET
                nav_brand = :nav_brand,
                nav_credit = :nav_credit,
                menu_watermark = :menu_watermark,
                nav_cta_label = :nav_cta_label,
                nav_home_label = :nav_home_label,
                nav_about_label = :nav_about_label,
                nav_projects_label = :nav_projects_label,
                nav_skills_label = :nav_skills_label,
                nav_contact_label = :nav_contact_label,
                footer_brand = :footer_brand,
                footer_role = :footer_role,
                footer_tagline = :footer_tagline,
                footer_detail_1_title = :footer_detail_1_title,
                footer_detail_1_body = :footer_detail_1_body,
                footer_detail_2_title = :footer_detail_2_title,
                footer_detail_2_body = :footer_detail_2_body,
                footer_copyright = :footer_copyright
            WHERE id = :id'
        );
    } else {
        $query = $database->prepare(
            'INSERT INTO site_settings (
                id, nav_brand, nav_credit, menu_watermark, nav_cta_label,
                nav_home_label, nav_about_label, nav_projects_label, nav_skills_label, nav_contact_label,
                footer_brand, footer_role, footer_tagline,
                footer_detail_1_title, footer_detail_1_body,
                footer_detail_2_title, footer_detail_2_body, footer_copyright
            ) VALUES (
                :id, :nav_brand, :nav_credit, :menu_watermark, :nav_cta_label,
                :nav_home_label, :nav_about_label, :nav_projects_label, :nav_skills_label, :nav_contact_label,
                :footer_brand, :footer_role, :footer_tagline,
                :footer_detail_1_title, :footer_detail_1_body,
                :footer_detail_2_title, :footer_detail_2_body, :footer_copyright
            )'
        );
    }

    $query->execute($fields);
    return getSiteSettings($database);
}
