<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/database.php';
require_once __DIR__ . '/lib/projects.php';
require_once __DIR__ . '/lib/contact.php';
require_once __DIR__ . '/lib/profile.php';
require_once __DIR__ . '/lib/skills.php';
require_once __DIR__ . '/lib/settings.php';
require_once __DIR__ . '/lib/bento.php';

header('Cache-Control: no-cache');

function escape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function hasYcbScreenshot(array $project): bool
{
    return rtrim((string) ($project['live_url'] ?? ''), '/') === 'https://ycb-company.netlify.app';
}

function displayHostChip(string $url): string
{
    $host = parse_url($url, PHP_URL_HOST);
    $path = parse_url($url, PHP_URL_PATH);
    if (!is_string($host) || $host === '') {
        return $url;
    }
    $cleanPath = is_string($path) && $path !== '/' ? rtrim($path, '/') : '';
    return $host . $cleanPath;
}

try {
    $db = \Portfolio\database();
    $projects = \Portfolio\listProjects($db, false);
    usort($projects, static fn (array $a, array $b): int => hasYcbScreenshot($b) <=> hasYcbScreenshot($a));
    $contactInfo = \Portfolio\getContactInfo($db);
    $siteProfile = \Portfolio\getSiteProfile($db);
    $siteSettings = \Portfolio\getSiteSettings($db);
    $skills = \Portfolio\listSkills($db, false);
    $allBento = \Portfolio\listBentoItems($db, false);
    $dbUnavailable = false;
} catch (Throwable $error) {
    error_log('Portfolio database unavailable: ' . get_class($error));
    $projects = [];
    $contactInfo = \Portfolio\defaultContactInfo();
    $siteProfile = \Portfolio\defaultSiteProfile();
    $siteSettings = \Portfolio\defaultSiteSettings();
    $skills = [];
    $allBento = [];
    $dbUnavailable = true;
}

$bentoBySection = [
    'experience' => [],
    'certification' => [],
    'goal' => [],
    'gallery' => [],
];
foreach ($allBento as $item) {
    if (isset($bentoBySection[$item['section']])) {
        $bentoBySection[$item['section']][] = $item;
    }
}

$skillGroups = [];
foreach ($skills as $skill) {
    $cat = trim((string) ($skill['category'] ?? '')) ?: 'Tools & Platforms';
    $skillGroups[$cat][] = $skill;
}

$envEmail = getenv('PORTFOLIO_CONTACT_EMAIL');
$contactEmail = filter_var(trim(($envEmail !== false && $envEmail !== '') ? $envEmail : $contactInfo['email']), FILTER_VALIDATE_EMAIL);
$contactHref = $contactEmail === false ? null : 'mailto:' . str_replace('%40', '@', rawurlencode($contactEmail));
$phoneHref = 'tel:' . preg_replace('/[^+\d]/', '', $contactInfo['phone']);
$githubUrl = $contactInfo['github_url'] ?: 'https://github.com/Mnlf48';
$linkedinUrl = $contactInfo['linkedin_url'] ?: 'https://www.linkedin.com/in/andie-entong-b270643a8/';
$facebookUrl = trim((string) ($siteProfile['facebook_url'] ?? ''));
$profileImageUrl = $siteProfile['image_url'] ?: 'assets/andie-entong.jpg';
$displayName = trim((string) ($siteProfile['about_name'] ?: trim($siteProfile['hero_first_name'] . ' ' . $siteProfile['hero_last_name'])));
$headlineRole = trim(($siteProfile['about_role_1'] ?: 'Junior Developer') . ($siteProfile['about_role_2'] !== '' ? ' · ' . $siteProfile['about_role_2'] : ''));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= escape($siteProfile['hero_role']) ?>">
    <title><?= escape($displayName) ?> | Portfolio</title>
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <link rel="preload" href="assets/fonts/manrope.ttf" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="assets/bento.css">
    <script src="assets/bento.js" defer></script>
</head>
<body id="top">
    <a class="skip-link" href="#main">Skip to content</a>

    <div class="page-shell">
        <header class="profile-header">
            <div class="profile-identity">
                <div class="profile-avatar">
                    <img src="<?= escape($profileImageUrl) ?>" alt="Portrait of <?= escape($displayName) ?>">
                </div>
                <div class="profile-meta">
                    <div class="profile-name-row">
                        <h1><?= escape($displayName) ?></h1>
                        <span class="verified-badge" title="Verified" aria-label="Verified">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M12 2 9.2 3.8l-3.3-.2-.8 3.2-2.7 1.9.8 3.3-.8 3.3 2.7 1.9.8 3.2 3.3-.2L12 22l2.8-1.8 3.3.2.8-3.2 2.7-1.9-.8-3.3.8-3.3-2.7-1.9-.8-3.2-3.3.2L12 2Zm-1.2 13.7-3.4-3.4 1.4-1.4 2 2 4.6-4.6 1.4 1.4-6 6Z"/>
                            </svg>
                        </span>
                    </div>
                    <p class="profile-location">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 1 1 18 0Z"/><circle cx="12" cy="10" r="3"/>
                        </svg>
                        <span><?= escape($contactInfo['location']) ?></span>
                    </p>
                    <p class="profile-role"><?= escape($headlineRole) ?></p>
                    <div class="profile-actions">
                        <a class="btn btn-primary" href="#projects">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
                            </svg>
                            <?= escape($siteProfile['hero_primary_label']) ?>
                        </a>
                        <button class="btn btn-secondary" type="button" data-open-contact>
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>
                            </svg>
                            <?= escape($siteProfile['hero_secondary_label']) ?>
                        </button>
                    </div>
                </div>
            </div>

            <button class="theme-toggle" id="theme-toggle" type="button" role="switch" aria-checked="false" aria-label="Toggle dark theme">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                <span class="theme-toggle-thumb" aria-hidden="true"></span>
            </button>
        </header>

        <main id="main" class="bento-grid" tabindex="-1">
            <div class="bento-top">
                <div class="bento-left-stack">
                    <section class="bento-card" id="about" aria-labelledby="about-heading">
                        <h2 class="card-heading" id="about-heading">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="12" cy="10" r="3"/><path d="M7 20c1-2.5 3-3.5 5-3.5s4 1 5 3.5"/></svg>
                            <?= escape($siteProfile['about_heading']) ?>
                        </h2>
                        <div class="about-copy">
                            <?php if (trim((string) ($siteProfile['hero_role'] ?? '')) !== ''): ?>
                                <p><?= escape($siteProfile['hero_role']) ?></p>
                            <?php endif; ?>
                            <p><?= escape($siteProfile['about_bio_1']) ?></p>
                            <?php if (trim((string) ($siteProfile['about_bio_2'] ?? '')) !== ''): ?>
                                <p><?= escape($siteProfile['about_bio_2']) ?></p>
                            <?php endif; ?>
                            <?php if (trim((string) ($siteProfile['about_bio_3'] ?? '')) !== ''): ?>
                                <p><?= escape($siteProfile['about_bio_3']) ?></p>
                            <?php endif; ?>
                        </div>
                    </section>

                    <section class="bento-card" id="skills" aria-labelledby="skills-heading">
                        <h2 class="card-heading" id="skills-heading">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m12 2 9 4.5-9 4.5-9-4.5L12 2Z"/><path d="m3 12 9 4.5 9-4.5"/><path d="m3 17.5 9 4.5 9-4.5"/></svg>
                            <?= escape($siteSettings['nav_skills_label']) ?>
                        </h2>
                        <div class="stack-groups">
                            <?php foreach ($skillGroups as $category => $groupSkills): ?>
                                <div class="stack-group">
                                    <h3 class="stack-group-title"><?= escape($category) ?></h3>
                                    <ul class="stack-pills">
                                        <?php foreach ($groupSkills as $skill): ?>
                                            <li class="stack-pill">
                                                <?php if ($skill['icon'] !== ''): ?>
                                                    <img src="<?= escape($skill['icon']) ?>" alt="" width="15" height="15" loading="lazy" decoding="async">
                                                <?php endif; ?>
                                                <span><?= escape($skill['name']) ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                </div>

                <section class="bento-card" id="experience" aria-labelledby="experience-heading">
                    <h2 class="card-heading" id="experience-heading">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/></svg>
                        Experience
                    </h2>
                    <ul class="timeline">
                        <?php foreach ($bentoBySection['experience'] as $item): ?>
                            <li class="timeline-item">
                                <div class="timeline-body">
                                    <h3 class="timeline-title"><?= escape($item['title']) ?></h3>
                                    <?php if ($item['subtitle'] !== ''): ?>
                                        <p class="timeline-subtitle"><?= escape($item['subtitle']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <?php if ($item['period'] !== ''): ?>
                                    <span class="timeline-period"><?= escape($item['period']) ?></span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            </div>

            <div class="bento-mid">
                <section class="bento-card" id="projects" aria-labelledby="projects-heading">
                    <h2 class="card-heading" id="projects-heading">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 7v10a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-6l-2-2H5a2 2 0 0 0-2 2Z"/></svg>
                        Recent <?= escape($siteSettings['nav_projects_label']) ?>
                    </h2>
                    <?php if ($dbUnavailable): ?>
                        <p class="subcard-desc">Projects are temporarily unavailable.</p>
                    <?php else: ?>
                        <div class="subcard-grid">
                            <?php foreach ($projects as $project): ?>
                                <?php
                                $thumb = !empty($project['image_url']) ? $project['image_url'] : (hasYcbScreenshot($project) ? 'assets/ycb-company.png' : '');
                                $desc = $project['description'] !== '' ? $project['description'] : (hasYcbScreenshot($project) ? 'NextUp digital queue & appointment platform by YCB Tech.' : '');
                                ?>
                                <article class="subcard">
                                    <?php if ($thumb !== ''): ?>
                                        <div class="subcard-thumb">
                                            <img src="<?= escape($thumb) ?>" alt="<?= escape($project['title']) ?> preview" loading="lazy" decoding="async">
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <h3 class="subcard-title"><?= escape($project['title']) ?></h3>
                                        <?php if ($desc !== ''): ?>
                                            <p class="subcard-desc"><?= escape($desc) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="subcard-links">
                                        <?php if ($project['live_url'] !== ''): ?>
                                            <a class="link-chip" href="<?= escape($project['live_url']) ?>" target="_blank" rel="noopener noreferrer"><?= escape(displayHostChip($project['live_url'])) ?> ↗</a>
                                        <?php endif; ?>
                                        <?php if ($project['source_url'] !== ''): ?>
                                            <a class="link-chip" href="<?= escape($project['source_url']) ?>" target="_blank" rel="noopener noreferrer">GitHub ↗</a>
                                        <?php endif; ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="bento-card" id="certifications" aria-labelledby="certifications-heading">
                    <h2 class="card-heading" id="certifications-heading">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                        Recent Certifications
                    </h2>
                    <div class="stack-cards">
                        <?php foreach ($bentoBySection['certification'] as $cert): ?>
                            <div class="mini-box">
                                <div class="mini-box-body">
                                    <h3 class="mini-box-title"><?= escape($cert['title']) ?></h3>
                                    <?php if ($cert['subtitle'] !== ''): ?>
                                        <p class="mini-box-sub"><?= escape($cert['subtitle']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <?php if ($cert['period'] !== ''): ?>
                                    <span class="timeline-period"><?= escape($cert['period']) ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>

            <div class="bento-bottom">
                <section class="bento-card" id="goals" aria-labelledby="goals-heading">
                    <h2 class="card-heading" id="goals-heading">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/></svg>
                        Goals
                    </h2>
                    <div class="stack-cards">
                        <?php foreach ($bentoBySection['goal'] as $goal): ?>
                            <div class="mini-box">
                                <p class="mini-box-sub" style="color: var(--ink);"><?= escape($goal['title']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="bento-card" id="socials" aria-labelledby="socials-heading">
                    <h2 class="card-heading" id="socials-heading">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                        Social Links
                    </h2>
                    <nav class="social-stack" aria-label="Social links">
                        <a class="social-row-link" href="<?= escape($linkedinUrl) ?>" target="_blank" rel="noopener noreferrer">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.45 2H3.55C2.69 2 2 2.68 2 3.52v16.96c0 .84.69 1.52 1.55 1.52h16.9c.86 0 1.55-.68 1.55-1.52V3.52c0-.84-.69-1.52-1.55-1.52ZM8.14 18.75H5.17V9.2h2.97v9.55ZM6.65 7.9a1.72 1.72 0 1 1 0-3.44 1.72 1.72 0 0 1 0 3.44Zm12.1 10.85h-2.96V14.1c0-1.11-.02-2.54-1.55-2.54-1.55 0-1.79 1.21-1.79 2.46v4.73H9.49V9.2h2.85v1.31h.04a3.12 3.12 0 0 1 2.8-1.54c3 0 3.57 1.98 3.57 4.55v5.23Z"/></svg>
                            <span>LinkedIn</span>
                        </a>
                        <a class="social-row-link" href="<?= escape($githubUrl) ?>" target="_blank" rel="noopener noreferrer">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 .5a12 12 0 0 0-3.79 23.39c.6.11.82-.26.82-.58v-2.04c-3.34.73-4.04-1.42-4.04-1.42-.55-1.39-1.33-1.76-1.33-1.76-1.09-.74.08-.73.08-.73 1.2.09 1.84 1.24 1.84 1.24 1.07 1.83 2.81 1.3 3.49 1 .11-.78.42-1.3.76-1.6-2.66-.3-5.47-1.33-5.47-5.93 0-1.31.47-2.38 1.24-3.22-.12-.3-.54-1.52.12-3.18 0 0 1.01-.32 3.3 1.23a11.5 11.5 0 0 1 6.02 0c2.29-1.55 3.3-1.23 3.3-1.23.66 1.66.24 2.88.12 3.18.77.84 1.24 1.91 1.24 3.22 0 4.61-2.81 5.63-5.49 5.92.43.37.82 1.1.82 2.22v3.29c0 .32.22.7.83.58A12 12 0 0 0 12 .5Z"/></svg>
                            <span>GitHub</span>
                        </a>
                        <?php if ($facebookUrl !== ''): ?>
                            <a class="social-row-link" href="<?= escape($facebookUrl) ?>" target="_blank" rel="noopener noreferrer">
                                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M22 12a10 10 0 1 0-11.56 9.88V14.9H7.9V12h2.54V9.8c0-2.5 1.49-3.88 3.77-3.88 1.09 0 2.23.2 2.23.2v2.46h-1.25c-1.24 0-1.63.77-1.63 1.57V12h2.77l-.44 2.9h-2.33v6.98A10 10 0 0 0 22 12Z"/></svg>
                                <span>Facebook</span>
                            </a>
                        <?php endif; ?>
                    </nav>
                </section>

                <div class="contact-cluster" id="contact">
                    <section class="bento-card contact-cta-box" aria-labelledby="contact-heading">
                        <div>
                            <h2 class="card-heading" id="contact-heading">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                <?= escape($siteSettings['nav_contact_label']) ?>
                            </h2>
                            <p class="contact-cta-text" style="margin-block-start: 0.65rem;"><?= escape($contactInfo['intro']) ?></p>
                        </div>
                        <button class="btn btn-secondary" type="button" data-open-contact style="justify-content: space-between; width: 100%;">
                            <span><?= escape($siteSettings['nav_cta_label']) ?></span>
                            <span aria-hidden="true">→</span>
                        </button>
                    </section>

                    <div class="contact-channels">
                        <?php if ($contactHref !== null): ?>
                            <a class="channel-card" href="<?= escape($contactHref) ?>">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                                <div class="channel-meta">
                                    <span class="channel-label">Email</span>
                                    <span class="channel-value"><?= escape($contactEmail) ?></span>
                                </div>
                            </a>
                        <?php endif; ?>
                        <a class="channel-card" href="<?= escape($phoneHref) ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92Z"/></svg>
                            <div class="channel-meta">
                                <span class="channel-label">Let's Talk</span>
                                <span class="channel-value"><?= escape($contactInfo['phone']) ?></span>
                            </div>
                        </a>
                        <button class="channel-card" type="button" data-open-contact>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg>
                            <div class="channel-meta">
                                <span class="channel-label">Message</span>
                                <span class="channel-value">Send a direct inquiry</span>
                            </div>
                        </button>
                    </div>
                </div>
            </div>

            <?php if ($bentoBySection['gallery'] !== []): ?>
                <section class="bento-card" id="gallery" aria-labelledby="gallery-heading">
                    <h2 class="card-heading" id="gallery-heading">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg>
                        Gallery
                    </h2>
                    <div class="gallery-grid">
                        <?php foreach ($bentoBySection['gallery'] as $photo): ?>
                            <button class="gallery-tile" type="button" data-gallery-src="<?= escape($photo['media_url']) ?>" data-gallery-alt="<?= escape($photo['title'] ?: 'Portfolio photo') ?>">
                                <img src="<?= escape($photo['media_url']) ?>" alt="<?= escape($photo['title'] ?: 'Gallery image') ?>" loading="lazy" decoding="async">
                                <?php if ($photo['title'] !== ''): ?>
                                    <span class="gallery-caption"><?= escape($photo['title']) ?></span>
                                <?php endif; ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </main>

        <footer class="site-footer" aria-label="Site footer">
            <p><?= escape($siteSettings['footer_copyright']) ?></p>
        </footer>
    </div>

    <button class="floating-cta" type="button" data-open-contact>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg>
        <span>Any question?</span>
    </button>

    <dialog class="bento-dialog" id="contact-dialog" aria-labelledby="contact-dialog-title">
        <div class="dialog-head">
            <h2 class="card-heading" id="contact-dialog-title">Send a Message</h2>
            <button class="dialog-close" id="close-contact-dialog" type="button" aria-label="Close contact form">✕</button>
        </div>
        <form class="modal-form" id="bento-contact-form" method="post" action="api/contact.php">
            <div class="modal-row">
                <div class="modal-field">
                    <label for="bento-first-name">First Name</label>
                    <input id="bento-first-name" name="first_name" type="text" autocomplete="given-name" required>
                    <span class="field-error"></span>
                </div>
                <div class="modal-field">
                    <label for="bento-last-name">Last Name</label>
                    <input id="bento-last-name" name="last_name" type="text" autocomplete="family-name" required>
                    <span class="field-error"></span>
                </div>
            </div>
            <div class="modal-field">
                <label for="bento-email">Email</label>
                <input id="bento-email" name="email" type="email" autocomplete="email" required>
                <span class="field-error"></span>
            </div>
            <div class="modal-field">
                <label for="bento-number">Number</label>
                <input id="bento-number" name="number" type="tel" autocomplete="tel" required>
                <span class="field-error"></span>
            </div>
            <div class="modal-field">
                <label for="bento-concern">Concern</label>
                <textarea id="bento-concern" name="concern" rows="4" required></textarea>
                <span class="field-error"></span>
            </div>
            <button class="btn btn-primary" type="submit" style="width: 100%;">Send Message</button>
            <p class="contact-status" id="bento-contact-status" role="status" aria-live="polite" hidden></p>
        </form>
    </dialog>

    <dialog class="bento-dialog lightbox-dialog" id="gallery-dialog" aria-labelledby="lightbox-title">
        <div class="dialog-head">
            <h2 class="card-heading" id="lightbox-title">Gallery</h2>
            <button class="dialog-close" id="close-lightbox" type="button" aria-label="Close image preview">✕</button>
        </div>
        <img class="lightbox-img" id="lightbox-img" alt="">
    </dialog>
</body>
</html>
