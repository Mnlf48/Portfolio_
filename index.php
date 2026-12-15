<?php
declare(strict_types=1);

require_once __DIR__ . '/lib/database.php';
require_once __DIR__ . '/lib/projects.php';
require_once __DIR__ . '/lib/contact.php';
require_once __DIR__ . '/lib/profile.php';
require_once __DIR__ . '/lib/skills.php';
require_once __DIR__ . '/lib/settings.php';

header('Cache-Control: no-cache');

function escape(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function hasYcbScreenshot(array $project): bool
{
    return rtrim($project['live_url'], '/') === 'https://ycb-company.netlify.app';
}

try {
    $db = \Portfolio\database();
    $projects = \Portfolio\listProjects($db, false);
    usort($projects, static fn (array $first, array $second): int => hasYcbScreenshot($second) <=> hasYcbScreenshot($first));
    $contactInfo = \Portfolio\getContactInfo($db);
    $siteProfile = \Portfolio\getSiteProfile($db);
    $siteSettings = \Portfolio\getSiteSettings($db);
    $skills = \Portfolio\listSkills($db, false);
    $projectsUnavailable = false;
} catch (Throwable $error) {
    error_log('Portfolio database unavailable: ' . get_class($error));
    $projects = [];
    $contactInfo = \Portfolio\defaultContactInfo();
    $siteProfile = \Portfolio\defaultSiteProfile();
    $siteSettings = \Portfolio\defaultSiteSettings();
    $skills = [];
    $projectsUnavailable = true;
}

$profileImageUrl = $siteProfile['image_url'] ?: 'assets/andie-entong.jpg';
$facebookUrl = trim((string) ($siteProfile['facebook_url'] ?? ''));
$aboutRoles = implode('|', array_values(array_filter([
    trim((string) ($siteProfile['about_role_1'] ?? '')),
    trim((string) ($siteProfile['about_role_2'] ?? '')),
], static fn (string $role): bool => $role !== '')));
if ($aboutRoles === '') {
    $aboutRoles = 'Junior Developer|3rd Year';
}

$envEmail = getenv('PORTFOLIO_CONTACT_EMAIL');
$contactEmail = filter_var(trim(($envEmail !== false && $envEmail !== '') ? $envEmail : $contactInfo['email']), FILTER_VALIDATE_EMAIL);
$contactHref = $contactEmail === false ? null : 'mailto:' . str_replace('%40', '@', rawurlencode($contactEmail));
$phoneHref = 'tel:' . preg_replace('/[^+\d]/', '', $contactInfo['phone']);
$githubUrl = $contactInfo['github_url'] ?: 'https://github.com/Mnlf48';
$linkedinUrl = $contactInfo['linkedin_url'] ?: 'https://www.linkedin.com/in/andie-entong-b270643a8/';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Andie Entong is a junior developer and computer science student at Western Mindanao State University. Explore selected web and Android projects.">
    <meta name="theme-color" content="#16261e">
    <title>Andie Entong | Junior Developer</title>
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <link rel="preload" href="assets/fonts/syne.ttf" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="assets/site.css">
    <link rel="stylesheet" href="assets/hero.css">
    <link rel="stylesheet" href="assets/menu.css">
    <link rel="stylesheet" href="assets/intro.css">
    <script src="assets/intro.js"></script>
    <script src="assets/hero-motion.js" defer></script>
    <script src="assets/hero-menu.js" defer></script>
    <script src="assets/section-nav.js" defer></script>
    <script src="assets/about-motion.js" defer></script>
    <script src="assets/work-motion.js" defer></script>
    <script src="assets/contact-form.js" defer></script>
    <script src="assets/skills-scatter.js" defer></script>
</head>
<body id="top">
    <div class="portfolio-intro" hidden aria-hidden="true">
        <div class="intro-surface"></div>
        <span class="intro-counter">REDIRECTING<span class="intro-dots" aria-hidden="true"><span>.</span><span>.</span><span>.</span></span></span>
    </div>
    <div class="nav-wipe" hidden aria-hidden="true"><span></span></div>
    <a class="skip" href="#home-title">Skip to content</a>
    <main id="main" tabindex="-1">
        <section class="hero" id="home" aria-labelledby="home-title">
            <div class="hero-card">
                <nav class="hero-nav" aria-label="Main navigation">
                    <div class="nav-row">
                        <a class="wordmark" href="#home" aria-label="<?= escape($siteSettings['nav_brand']) ?> home, <?= escape($siteSettings['nav_credit']) ?>">
                            <span class="nav-brand-name"><?= escape($siteSettings['nav_brand']) ?><?php if ($siteSettings['nav_credit'] !== ''): ?><small class="nav-brand-credit"><?= escape($siteSettings['nav_credit']) ?></small><?php endif; ?></span>
                        </a>
                        <div class="nav-actions">
                            <a class="nav-pill nav-contact" href="#contact"><?= escape($siteSettings['nav_cta_label']) ?></a>
                            <button class="nav-pill menu-toggle" type="button" hidden aria-controls="site-menu" aria-expanded="false" aria-label="Menu">
                                <span class="menu-labels" aria-hidden="true"><span class="menu-label">Menu</span><span class="close-label">Close</span></span>
                                <span class="burger-icon" aria-hidden="true"><span></span><span></span><span></span></span>
                            </button>
                        </div>
                    </div>
                    <div class="menu-overlay" id="site-menu">
                        <div class="menu-card">
                            <svg class="menu-strokes" aria-hidden="true" focusable="false"><path></path></svg>
                            <span class="menu-outline" aria-hidden="true"><?= escape($siteSettings['menu_watermark']) ?></span>
                            <ul class="site-menu" role="list">
                                <li><a href="#home" aria-current="location"><span class="menu-index" aria-hidden="true">01</span><span class="menu-line" aria-hidden="true"></span><span class="menu-title"><?= escape($siteSettings['nav_home_label']) ?></span></a></li>
                                <li><a href="#about"><span class="menu-index" aria-hidden="true">02</span><span class="menu-line" aria-hidden="true"></span><span class="menu-title"><?= escape($siteSettings['nav_about_label']) ?></span></a></li>
                                <li><a href="#work"><span class="menu-index" aria-hidden="true">03</span><span class="menu-line" aria-hidden="true"></span><span class="menu-title"><?= escape($siteSettings['nav_projects_label']) ?></span></a></li>
                                <li><a href="#skills"><span class="menu-index" aria-hidden="true">04</span><span class="menu-line" aria-hidden="true"></span><span class="menu-title"><?= escape($siteSettings['nav_skills_label']) ?></span></a></li>
                                <li><a href="#contact"><span class="menu-index" aria-hidden="true">05</span><span class="menu-line" aria-hidden="true"></span><span class="menu-title"><?= escape($siteSettings['nav_contact_label']) ?></span></a></li>
                            </ul>
                        </div>
                    </div>
                </nav>
                <div class="hero-body">
                    <div class="hero-copy">
                        <h1 id="home-title" tabindex="-1" aria-label="<?= escape(trim($siteProfile['hero_greeting'] . ' ' . $siteProfile['hero_first_name'] . ' ' . $siteProfile['hero_last_name'])) ?>">
                            <?php if ($siteProfile['hero_greeting'] !== ''): ?>
                                <span class="hero-greeting"><?= escape($siteProfile['hero_greeting']) ?></span>
                            <?php endif; ?>
                            <span class="hero-name-line" data-hero-phrase><?= escape($siteProfile['hero_first_name']) ?><?php if ($siteProfile['hero_last_name'] === ''): ?><span class="hero-period" aria-hidden="true">.</span><?php endif; ?></span>
                            <?php if ($siteProfile['hero_last_name'] !== ''): ?>
                                <span class="hero-name-line"><span data-hero-phrase><?= escape($siteProfile['hero_last_name']) ?></span><span class="hero-period" aria-hidden="true">.</span></span>
                            <?php endif; ?>
                        </h1>
                        <p class="hero-role"><?= escape($siteProfile['hero_role']) ?></p>
                        <div class="hero-actions">
                            <a class="button hero-primary" href="#work"><?= escape($siteProfile['hero_primary_label']) ?> <span aria-hidden="true">↓</span></a>
                            <a class="button hero-secondary" href="#about"><?= escape($siteProfile['hero_secondary_label']) ?></a>
                        </div>
                    </div>
                    <div class="hero-avatar">
                        <img src="<?= escape($profileImageUrl) ?>" alt="Portrait of <?= escape($siteProfile['about_name']) ?>">
                    </div>
                </div>
                <div class="hero-footer">
                    <nav class="hero-socials" aria-label="Social profiles">
                        <a href="<?= escape($githubUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="GitHub">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">
                                <path d="M12 .5a12 12 0 0 0-3.79 23.39c.6.11.82-.26.82-.58v-2.04c-3.34.73-4.04-1.42-4.04-1.42-.55-1.39-1.33-1.76-1.33-1.76-1.09-.74.08-.73.08-.73 1.2.09 1.84 1.24 1.84 1.24 1.07 1.83 2.81 1.3 3.49 1 .11-.78.42-1.3.76-1.6-2.66-.3-5.47-1.33-5.47-5.93 0-1.31.47-2.38 1.24-3.22-.12-.3-.54-1.52.12-3.18 0 0 1.01-.32 3.3 1.23a11.5 11.5 0 0 1 6.02 0c2.29-1.55 3.3-1.23 3.3-1.23.66 1.66.24 2.88.12 3.18.77.84 1.24 1.91 1.24 3.22 0 4.61-2.81 5.63-5.49 5.92.43.37.82 1.1.82 2.22v3.29c0 .32.22.7.83.58A12 12 0 0 0 12 .5Z"/>
                            </svg>
                        </a>
                        <a href="<?= escape($linkedinUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">
                                <path d="M20.45 2H3.55C2.69 2 2 2.68 2 3.52v16.96c0 .84.69 1.52 1.55 1.52h16.9c.86 0 1.55-.68 1.55-1.52V3.52c0-.84-.69-1.52-1.55-1.52ZM8.14 18.75H5.17V9.2h2.97v9.55ZM6.65 7.9a1.72 1.72 0 1 1 0-3.44 1.72 1.72 0 0 1 0 3.44Zm12.1 10.85h-2.96V14.1c0-1.11-.02-2.54-1.55-2.54-1.55 0-1.79 1.21-1.79 2.46v4.73H9.49V9.2h2.85v1.31h.04a3.12 3.12 0 0 1 2.8-1.54c3 0 3.57 1.98 3.57 4.55v5.23Z"/>
                            </svg>
                        </a>
                        <?php if ($facebookUrl !== ''): ?>
                        <a href="<?= escape($facebookUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">
                                <path d="M22 12a10 10 0 1 0-11.56 9.88V14.9H7.9V12h2.54V9.8c0-2.5 1.49-3.88 3.77-3.88 1.09 0 2.23.2 2.23.2v2.46h-1.25c-1.24 0-1.63.77-1.63 1.57V12h2.77l-.44 2.9h-2.33v6.98A10 10 0 0 0 22 12Z"/>
                            </svg>
                        </a>
                        <?php endif; ?>
                    </nav>
                    <?php if ($contactHref !== null): ?>
                        <a class="hero-email" href="<?= escape($contactHref) ?>"><?= escape($contactEmail) ?></a>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="screen about" id="about" aria-labelledby="about-title">
            <div class="shell about-content">
                <h2 class="about-title" id="about-title"><?= escape($siteProfile['about_heading']) ?></h2>
                <div class="about-me">
                    <div class="about-profile">
                        <div class="about-image-box">
                            <img src="<?= escape($profileImageUrl) ?>" alt="Portrait of <?= escape($siteProfile['about_name']) ?>">
                        </div>
                    </div>
                    <div class="about-description">
                        <div class="about-name-role">
                            <h3><?= escape($siteProfile['about_name']) ?></h3>
                            <div class="about-role">
                                <p aria-label="<?= escape(str_replace('|', ', ', $aboutRoles)) ?>"><span class="about-role-typed" data-roles="<?= escape($aboutRoles) ?>"><?= escape($siteProfile['about_role_1'] ?: 'Junior Developer') ?></span><span class="about-role-cursor" aria-hidden="true"></span></p>
                            </div>
                        </div>
                        <div class="about-bio">
                            <p><?= escape($siteProfile['about_bio_1']) ?></p>
                            <?php if (trim((string) ($siteProfile['about_bio_2'] ?? '')) !== ''): ?>
                                <p><?= escape($siteProfile['about_bio_2']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="screen work" id="work" aria-labelledby="work-title">
            <div class="shell">
                <h2 class="section-heading work-title" id="work-title">Projects</h2>
                <?php if ($projectsUnavailable): ?>
                    <p class="empty-state">Projects are temporarily unavailable. Please try again later.</p>
                <?php else: ?>
                    <?php
                    $displayProjects = array_slice($projects, 0, 6);
                    while (count($displayProjects) < 6) {
                        $number = count($displayProjects) + 1;
                        $displayProjects[] = [
                            'title' => "Project {$number}",
                            'description' => 'Short project description placeholder.',
                            'technologies' => [],
                            'live_url' => '',
                            'source_url' => '',
                        ];
                    }
                    ?>
                    <ul class="project-list" role="list">
                        <?php foreach ($displayProjects as $project): ?>
                            <?php
                            $featured = hasYcbScreenshot($project);
                            $description = $project['description'];
                            if ($description === '' && $featured) {
                                $description = 'NextUp is a digital queue and appointment platform by YCB Tech.';
                            }
                            ?>
                            <li>
                                <article class="project">
                                    <div class="project-media">
                                        <?php if (!empty($project['image_url'])): ?>
                                            <img class="project-screenshot" src="<?= escape($project['image_url']) ?>" loading="lazy" decoding="async" alt="<?= escape($project['title']) ?> preview">
                                        <?php elseif ($featured): ?>
                                            <img class="project-screenshot" src="assets/ycb-company.png" width="1919" height="1062" loading="lazy" decoding="async" alt="NextUp by YCB Tech landing page for digital queues and appointments">
                                        <?php else: ?>
                                            <span class="project-placeholder">Image placeholder</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="project-copy">
                                        <h3><?= escape($project['title']) ?></h3>
                                        <?php if ($description !== ''): ?>
                                            <p class="description"><?= escape($description) ?></p>
                                        <?php endif; ?>
                                        <div class="project-links">
                                            <?php if ($project['source_url'] !== ''): ?>
                                                <a class="project-link" href="<?= escape($project['source_url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="View GitHub repository for <?= escape($project['title']) ?>">GitHub <span aria-hidden="true">↗</span></a>
                                            <?php else: ?>
                                                <span class="project-link project-link-muted" aria-disabled="true">GitHub</span>
                                            <?php endif; ?>
                                            <?php if ($project['live_url'] !== ''): ?>
                                                <a class="project-link" href="<?= escape($project['live_url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="Visit live URL for <?= escape($project['title']) ?>">Live URL <span aria-hidden="true">↗</span></a>
                                            <?php else: ?>
                                                <span class="project-link project-link-muted" aria-disabled="true">Live URL</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </article>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </section>

        <section class="screen skills" id="skills" aria-labelledby="skills-title">
            <div class="skills-card">
                <h2 class="skills-title" id="skills-title"><?= escape($siteSettings['nav_skills_label']) ?></h2>
                <ul class="skill-scatter" role="list" aria-label="Technical skills">
                    <?php foreach ($skills as $skill): ?>
                        <li class="skill-item" tabindex="0" title="<?= escape($skill['name']) ?>" aria-label="<?= escape($skill['name']) ?>">
                            <img src="<?= escape($skill['icon']) ?>" alt="<?= escape($skill['name']) ?>" width="64" height="64" loading="lazy" decoding="async">
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>

        <section class="screen contact" id="contact" aria-labelledby="contact-title">
            <div class="shell contact-shell">
                <h2 class="section-heading contact-title" id="contact-title">Contact Me</h2>
                <div class="contact-layout">
                    <div class="contact-info">
                        <p class="contact-intro"><?= escape($contactInfo['intro']) ?></p>
                        <dl class="contact-details">
                            <?php if ($contactHref !== null): ?>
                                <div>
                                    <dt>Email</dt>
                                    <dd><a href="<?= escape($contactHref) ?>"><?= escape($contactEmail) ?></a></dd>
                                </div>
                            <?php endif; ?>
                            <div>
                                <dt>Phone</dt>
                                <dd><a href="<?= escape($phoneHref) ?>"><?= escape($contactInfo['phone']) ?></a></dd>
                            </div>
                            <div>
                                <dt>Location</dt>
                                <dd><?= escape($contactInfo['location']) ?></dd>
                            </div>
                        </dl>
                        <nav class="contact-socials" aria-label="Social links">
                            <a class="button" href="<?= escape($githubUrl) ?>" target="_blank" rel="noopener noreferrer">GitHub</a>
                            <a class="button" href="<?= escape($linkedinUrl) ?>" target="_blank" rel="noopener noreferrer">LinkedIn</a>
                        </nav>
                    </div>
                    <form class="contact-form" action="api/contact.php" method="post" novalidate>
                        <div class="contact-row">
                            <div class="contact-field">
                                <label for="contact-first-name">First Name</label>
                                <input id="contact-first-name" name="first_name" type="text" autocomplete="given-name" required>
                                <span class="field-error" aria-live="polite"></span>
                            </div>
                            <div class="contact-field">
                                <label for="contact-last-name">Last Name</label>
                                <input id="contact-last-name" name="last_name" type="text" autocomplete="family-name" required>
                                <span class="field-error" aria-live="polite"></span>
                            </div>
                        </div>
                        <div class="contact-field">
                            <label for="contact-email">Email</label>
                            <input id="contact-email" name="email" type="email" autocomplete="email" required>
                            <span class="field-error" aria-live="polite"></span>
                        </div>
                        <div class="contact-field">
                            <label for="contact-number">Number</label>
                            <input id="contact-number" name="number" type="tel" autocomplete="tel" required>
                            <span class="field-error" aria-live="polite"></span>
                        </div>
                        <div class="contact-field">
                            <label for="contact-concern">Concern</label>
                            <textarea id="contact-concern" name="concern" rows="4" required></textarea>
                            <span class="field-error" aria-live="polite"></span>
                        </div>
                        <button class="contact-submit" type="submit">Send Message</button>
                        <p class="contact-status" role="status" aria-live="polite" hidden></p>
                    </form>
                </div>
            </div>
        </section>
    </main>
    <footer class="site-footer" aria-label="Site footer">
        <div class="footer-panel">
            <div class="shell footer-inner">
                <div class="footer-brand">
                    <a class="footer-wordmark" href="#home"><?= escape($siteSettings['footer_brand']) ?></a>
                    <?php if ($siteSettings['footer_role'] !== ''): ?>
                        <p class="footer-credit"><?= escape($siteSettings['footer_role']) ?></p>
                    <?php endif; ?>
                    <?php if ($siteSettings['footer_tagline'] !== ''): ?>
                        <p class="footer-tagline"><?= escape($siteSettings['footer_tagline']) ?></p>
                    <?php endif; ?>
                    <a class="footer-top" href="#top">Back to top <span aria-hidden="true">↑</span></a>
                </div>
                <nav class="footer-links" aria-label="Footer">
                    <h2>Explore</h2>
                    <a href="#home"><?= escape($siteSettings['nav_home_label']) ?></a>
                    <a href="#about"><?= escape($siteSettings['nav_about_label']) ?></a>
                    <a href="#work"><?= escape($siteSettings['nav_projects_label']) ?></a>
                    <a href="#skills"><?= escape($siteSettings['nav_skills_label']) ?></a>
                    <a href="#contact"><?= escape($siteSettings['nav_contact_label']) ?></a>
                </nav>
                <div class="footer-resources">
                    <h2>Portfolio details</h2>
                    <details>
                        <summary><?= escape($siteSettings['footer_detail_1_title']) ?></summary>
                        <p><?= escape($siteSettings['footer_detail_1_body']) ?></p>
                    </details>
                    <details>
                        <summary><?= escape($siteSettings['footer_detail_2_title']) ?></summary>
                        <p><?= escape($siteSettings['footer_detail_2_body']) ?></p>
                    </details>
                </div>
                <div class="footer-contact">
                    <h2>Get in touch</h2>
                    <?php if ($contactHref !== null): ?>
                        <a href="<?= escape($contactHref) ?>"><?= escape($contactEmail) ?></a>
                    <?php endif; ?>
                    <a href="<?= escape($phoneHref) ?>"><?= escape($contactInfo['phone']) ?></a>
                    <address><?= escape($contactInfo['location']) ?></address>
                    <nav class="footer-socials" aria-label="Social profiles">
                        <a href="<?= escape($githubUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="GitHub">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">
                                <path d="M12 .5a12 12 0 0 0-3.79 23.39c.6.11.82-.26.82-.58v-2.04c-3.34.73-4.04-1.42-4.04-1.42-.55-1.39-1.33-1.76-1.33-1.76-1.09-.74.08-.73.08-.73 1.2.09 1.84 1.24 1.84 1.24 1.07 1.83 2.81 1.3 3.49 1 .11-.78.42-1.3.76-1.6-2.66-.3-5.47-1.33-5.47-5.93 0-1.31.47-2.38 1.24-3.22-.12-.3-.54-1.52.12-3.18 0 0 1.01-.32 3.3 1.23a11.5 11.5 0 0 1 6.02 0c2.29-1.55 3.3-1.23 3.3-1.23.66 1.66.24 2.88.12 3.18.77.84 1.24 1.91 1.24 3.22 0 4.61-2.81 5.63-5.49 5.92.43.37.82 1.1.82 2.22v3.29c0 .32.22.7.83.58A12 12 0 0 0 12 .5Z"/>
                            </svg>
                        </a>
                        <a href="<?= escape($linkedinUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">
                                <path d="M20.45 2H3.55C2.69 2 2 2.68 2 3.52v16.96c0 .84.69 1.52 1.55 1.52h16.9c.86 0 1.55-.68 1.55-1.52V3.52c0-.84-.69-1.52-1.55-1.52ZM8.14 18.75H5.17V9.2h2.97v9.55ZM6.65 7.9a1.72 1.72 0 1 1 0-3.44 1.72 1.72 0 0 1 0 3.44Zm12.1 10.85h-2.96V14.1c0-1.11-.02-2.54-1.55-2.54-1.55 0-1.79 1.21-1.79 2.46v4.73H9.49V9.2h2.85v1.31h.04a3.12 3.12 0 0 1 2.8-1.54c3 0 3.57 1.98 3.57 4.55v5.23Z"/>
                            </svg>
                        </a>
                    </nav>
                </div>
                <p class="footer-copyright"><?= escape($siteSettings['footer_copyright']) ?></p>
            </div>
        </div>
    </footer>
</body>
</html>
