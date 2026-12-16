<?php

declare(strict_types=1);

namespace Portfolio;

use PDO;
use PDOException;

function pathContains(string $directory, string $path): bool
{
    $directory = rtrim(str_replace('\\', '/', $directory), '/');
    $path = str_replace('\\', '/', $path);
    if (DIRECTORY_SEPARATOR === '\\') {
        $directory = strtolower($directory);
        $path = strtolower($path);
    }
    return $path === $directory || str_starts_with($path, $directory . '/');
}

function localDatabasePath(): string
{
    $path = getenv('PORTFOLIO_SQLITE_PATH');
    if ($path === false || $path === '') {
        throw new \RuntimeException('Set PORTFOLIO_SQLITE_PATH to use SQLite explicitly.');
    }

    $directory = realpath(dirname($path));
    $documentRoot = realpath(($_SERVER['DOCUMENT_ROOT'] ?? '') ?: dirname(__DIR__));
    if ($directory === false || $documentRoot === false) {
        throw new \RuntimeException('The database directory must already exist.');
    }

    $path = $directory . DIRECTORY_SEPARATOR . basename($path);
    if (is_link($path) || pathContains($documentRoot, $path)) {
        throw new \RuntimeException('Keep the SQLite database outside the web document root.');
    }
    return $path;
}

function parseDatabaseUrl(string $url): ?array
{
    $parts = parse_url($url);
    if ($parts === false || empty($parts['scheme']) || empty($parts['host']) || empty($parts['path'])) {
        return null;
    }

    $scheme = strtolower($parts['scheme']);
    if (!in_array($scheme, ['mysql', 'mysql2', 'postgres', 'postgresql'], true)) {
        return null;
    }

    $driver = str_starts_with($scheme, 'mysql') ? 'mysql' : 'pgsql';
    $port = $parts['port'] ?? ($driver === 'mysql' ? 3306 : 5432);
    $dbName = ltrim($parts['path'], '/');
    $dsn = $driver === 'mysql'
        ? sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $parts['host'], $port, $dbName)
        : sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=require', $parts['host'], $port, $dbName);

    return [
        'dsn' => $dsn,
        'user' => isset($parts['user']) ? rawurldecode($parts['user']) : null,
        'password' => isset($parts['pass']) ? rawurldecode($parts['pass']) : null,
    ];
}

function localMysqlConnection(array $options): PDO
{
    $host = getenv('PORTFOLIO_MYSQL_HOST') ?: '127.0.0.1';
    $port = (int) (getenv('PORTFOLIO_MYSQL_PORT') ?: 3306);
    $dbName = getenv('PORTFOLIO_MYSQL_DATABASE') ?: 'portfolio';
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $dbName)) {
        throw new \RuntimeException('Invalid local MySQL database name.');
    }

    $user = getenv('PORTFOLIO_DB_USER');
    $user = ($user === false || $user === '') ? 'root' : $user;
    $password = getenv('PORTFOLIO_DB_PASSWORD');
    $password = $password === false ? '' : $password;

    $serverDsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $host, $port);
    $options[PDO::ATTR_EMULATE_PREPARES] = false;
    $server = new PDO($serverDsn, $user, $password, $options);
    $server->exec(
        sprintf('CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci', $dbName)
    );
    $server->exec(sprintf('USE `%s`', $dbName));
    return $server;
}

function database(): PDO
{
    static $connections = [];

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    $dsn = getenv('PORTFOLIO_DB_DSN');
    $user = getenv('PORTFOLIO_DB_USER') ?: null;
    $password = getenv('PORTFOLIO_DB_PASSWORD');
    $password = $password === false ? null : $password;

    if (($dsn === false || $dsn === '')) {
        $urlEnv = getenv('MYSQL_URL') ?: getenv('DATABASE_URL');
        if (is_string($urlEnv) && $urlEnv !== '') {
            $parsed = parseDatabaseUrl($urlEnv);
            if ($parsed !== null) {
                $dsn = $parsed['dsn'];
                $user ??= $parsed['user'];
                $password ??= $parsed['password'];
            }
        }
    }

    $cacheKey = hash('sha256', implode('|', [
        (string) ($dsn ?: ''),
        (string) ($user ?? ''),
        (string) (getenv('PORTFOLIO_SQLITE_PATH') ?: ''),
        (string) (getenv('PORTFOLIO_MYSQL_HOST') ?: ''),
        (string) (getenv('PORTFOLIO_MYSQL_PORT') ?: ''),
        (string) (getenv('PORTFOLIO_MYSQL_DATABASE') ?: ''),
    ]));

    if (isset($connections[$cacheKey])) {
        return $connections[$cacheKey];
    }

    if ($dsn === false || $dsn === '') {
        $sqlitePath = getenv('PORTFOLIO_SQLITE_PATH');
        if ($sqlitePath !== false && $sqlitePath !== '') {
            $database = new PDO('sqlite:' . localDatabasePath(), null, null, $options);
            $database->exec('PRAGMA busy_timeout = 5000');
        } else {
            if (getenv('VERCEL') || getenv('VERCEL_ENV') || getenv('PORTFOLIO_REQUIRE_REMOTE_DB') === '1') {
                throw new \RuntimeException('Set a persistent MySQL database for the deployed site.');
            }
            $remote = $_SERVER['REMOTE_ADDR'] ?? '';
            if (PHP_SAPI !== 'cli' && !in_array($remote, ['127.0.0.1', '::1'], true)) {
                throw new \RuntimeException('Set PORTFOLIO_DB_DSN for non-local access.');
            }
            $database = localMysqlConnection($options);
        }
    } else {
        if (!str_starts_with($dsn, 'mysql:') && !str_starts_with($dsn, 'pgsql:')) {
            throw new \RuntimeException('Use a MySQL or PostgreSQL PDO DSN.');
        }

        $options[PDO::ATTR_EMULATE_PREPARES] = false;
        if (str_starts_with($dsn, 'mysql:')) {
            $mysqlCa = getenv('PORTFOLIO_DB_SSL_CA');
            if (($mysqlCa === false || $mysqlCa === '') && (getenv('PORTFOLIO_DB_SSL') === '1' || str_contains($dsn, 'tidbcloud.com'))) {
                foreach (['/etc/ssl/cert.pem', '/etc/ssl/certs/ca-certificates.crt', '/etc/pki/tls/certs/ca-bundle.crt'] as $candidate) {
                    if (is_file($candidate)) {
                        $mysqlCa = $candidate;
                        break;
                    }
                }
            }
            if ($mysqlCa !== false && $mysqlCa !== '') {
                $options[PDO::MYSQL_ATTR_SSL_CA] = $mysqlCa;
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
            }
        }
        $database = new PDO($dsn, $user, $password, $options);
    }

    initializeDatabase($database);
    $connections[$cacheKey] = $database;
    return $database;
}

function initializeDatabase(PDO $database): void
{
    try {
        $ready = $database->query("SELECT 1 FROM portfolio_setup WHERE name = 'schema-v4'")->fetchColumn();
        if ($ready) {
            return;
        }
    } catch (\Throwable) {
        // Table or schema marker does not exist yet; run full initialization below.
    }

    $driver = $database->getAttribute(PDO::ATTR_DRIVER_NAME);
    $id = match ($driver) {
        'pgsql' => 'INTEGER GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY',
        'mysql' => 'INTEGER AUTO_INCREMENT PRIMARY KEY',
        default => 'INTEGER PRIMARY KEY AUTOINCREMENT',
    };
    $tableOptions = $driver === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

    $imageType = $driver === 'mysql' ? 'MEDIUMTEXT' : 'TEXT';
    $database->exec(
        "CREATE TABLE IF NOT EXISTS projects (
            id $id,
            title VARCHAR(120) NOT NULL,
            description TEXT NOT NULL,
            technologies TEXT NOT NULL,
            live_url VARCHAR(2048) NOT NULL,
            source_url VARCHAR(2048) NOT NULL,
            image_url $imageType,
            published SMALLINT NOT NULL
        )$tableOptions"
    );
    try {
        $database->query('SELECT image_url FROM projects LIMIT 0');
    } catch (\Throwable) {
        $database->exec("ALTER TABLE projects ADD COLUMN image_url $imageType");
    }
    $database->exec(
        "CREATE TABLE IF NOT EXISTS contact_info (
            id SMALLINT PRIMARY KEY,
            intro TEXT NOT NULL,
            email VARCHAR(255) NOT NULL,
            phone VARCHAR(40) NOT NULL,
            location VARCHAR(255) NOT NULL,
            github_url VARCHAR(2048) NOT NULL,
            linkedin_url VARCHAR(2048) NOT NULL
        )$tableOptions"
    );
    $database->exec(
        "CREATE TABLE IF NOT EXISTS contact_messages (
            id $id,
            first_name VARCHAR(80) NOT NULL,
            last_name VARCHAR(80) NOT NULL,
            email VARCHAR(255) NOT NULL,
            number VARCHAR(40) NOT NULL,
            concern TEXT NOT NULL,
            status VARCHAR(20) NOT NULL,
            created_at VARCHAR(32) NOT NULL
        )$tableOptions"
    );
    $database->exec(
        "CREATE TABLE IF NOT EXISTS admin_users (
            id $id,
            username VARCHAR(60) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at VARCHAR(32) NOT NULL
        )$tableOptions"
    );
    $database->exec(
        "CREATE TABLE IF NOT EXISTS admin_sessions (
            token_hash CHAR(64) PRIMARY KEY,
            user_id INTEGER NOT NULL,
            csrf_token CHAR(64) NOT NULL,
            expires_at VARCHAR(32) NOT NULL
        )$tableOptions"
    );
    $database->exec(
        "CREATE TABLE IF NOT EXISTS site_profile (
            id SMALLINT PRIMARY KEY,
            image_url $imageType,
            hero_greeting VARCHAR(80),
            hero_first_name VARCHAR(80),
            hero_last_name VARCHAR(80),
            hero_role TEXT NOT NULL,
            hero_primary_label VARCHAR(60),
            hero_secondary_label VARCHAR(60),
            facebook_url VARCHAR(2048),
            about_heading VARCHAR(80),
            about_name VARCHAR(120),
            about_role_1 VARCHAR(80) NOT NULL,
            about_role_2 VARCHAR(80) NOT NULL,
            about_bio_1 TEXT NOT NULL,
            about_bio_2 TEXT NOT NULL
        )$tableOptions"
    );
    ensureTableColumns($database, 'site_profile', [
        'hero_greeting' => 'VARCHAR(80)',
        'hero_first_name' => 'VARCHAR(80)',
        'hero_last_name' => 'VARCHAR(80)',
        'hero_primary_label' => 'VARCHAR(60)',
        'hero_secondary_label' => 'VARCHAR(60)',
        'facebook_url' => 'VARCHAR(2048)',
        'about_heading' => 'VARCHAR(80)',
        'about_name' => 'VARCHAR(120)',
        'about_bio_3' => 'TEXT',
    ]);
    $database->exec(
        "CREATE TABLE IF NOT EXISTS skills (
            id $id,
            name VARCHAR(80) NOT NULL,
            category VARCHAR(60),
            icon $imageType NOT NULL,
            sort_order INTEGER NOT NULL,
            visible SMALLINT NOT NULL
        )$tableOptions"
    );
    ensureTableColumns($database, 'skills', [
        'category' => 'VARCHAR(60)',
    ]);
    $database->exec(
        "CREATE TABLE IF NOT EXISTS bento_items (
            id $id,
            section VARCHAR(32) NOT NULL,
            title VARCHAR(160) NOT NULL,
            subtitle VARCHAR(255) NOT NULL,
            period VARCHAR(40) NOT NULL,
            media_url $imageType,
            link_url VARCHAR(2048) NOT NULL,
            sort_order INTEGER NOT NULL,
            visible SMALLINT NOT NULL
        )$tableOptions"
    );
    $database->exec(
        "CREATE TABLE IF NOT EXISTS site_settings (
            id SMALLINT PRIMARY KEY,
            nav_brand VARCHAR(80) NOT NULL,
            nav_credit VARCHAR(80) NOT NULL,
            menu_watermark VARCHAR(80) NOT NULL,
            nav_cta_label VARCHAR(60) NOT NULL,
            nav_home_label VARCHAR(60) NOT NULL,
            nav_about_label VARCHAR(60) NOT NULL,
            nav_projects_label VARCHAR(60) NOT NULL,
            nav_skills_label VARCHAR(60) NOT NULL,
            nav_contact_label VARCHAR(60) NOT NULL,
            footer_brand VARCHAR(80) NOT NULL,
            footer_role VARCHAR(120) NOT NULL,
            footer_tagline VARCHAR(255) NOT NULL,
            footer_detail_1_title VARCHAR(100) NOT NULL,
            footer_detail_1_body TEXT NOT NULL,
            footer_detail_2_title VARCHAR(100) NOT NULL,
            footer_detail_2_body TEXT NOT NULL,
            footer_copyright VARCHAR(160) NOT NULL
        )$tableOptions"
    );
    $database->exec(
        "CREATE TABLE IF NOT EXISTS portfolio_setup (
            name VARCHAR(60) PRIMARY KEY
        )$tableOptions"
    );

    seedOnce($database, 'first-project', static function (PDO $database): void {
        $database->exec(
            "INSERT INTO projects (title, description, technologies, live_url, source_url, published)
            VALUES ('YCb Company', '', '[]', 'https://ycb-company.netlify.app/', '', 1)"
        );
    });

    seedOnce($database, 'resume-projects', seedResumeProjects(...));
    seedOnce($database, 'contact-info', seedContactInfo(...));
    seedOnce($database, 'site-profile', seedSiteProfile(...));
    seedOnce($database, 'default-skills', seedDefaultSkills(...));
    seedOnce($database, 'skill-categories-v4', seedSkillCategories(...));
    seedOnce($database, 'default-bento', seedDefaultBento(...));
    seedOnce($database, 'site-settings', seedSiteSettings(...));
    seedOnce($database, 'schema-v4', static function (): void {});
}

function ensureTableColumns(PDO $database, string $table, array $columns): void
{
    foreach ($columns as $column => $definition) {
        try {
            $database->query("SELECT $column FROM $table LIMIT 0");
        } catch (\Throwable) {
            $database->exec("ALTER TABLE $table ADD COLUMN $column $definition");
        }
    }
}

function seedOnce(PDO $database, string $name, callable $seed): void
{
    $check = $database->prepare('SELECT 1 FROM portfolio_setup WHERE name = :name');
    $check->execute(['name' => $name]);
    if ($check->fetchColumn()) {
        return;
    }
    $check->closeCursor();

    $database->beginTransaction();
    try {
        $claim = $database->prepare('INSERT INTO portfolio_setup (name) VALUES (:name)');
        $claim->execute(['name' => $name]);
    } catch (PDOException $error) {
        $database->rollBack();
        if (in_array((string) $error->getCode(), ['23000', '23505'], true)) {
            return;
        }
        throw $error;
    }

    try {
        $seed($database);
        $database->commit();
    } catch (\Throwable $error) {
        $database->rollBack();
        throw $error;
    }
}

function seedSiteProfile(PDO $database): void
{
    $insert = $database->prepare(
        'INSERT INTO site_profile (id, image_url, hero_greeting, hero_first_name, hero_last_name, hero_role, hero_primary_label, hero_secondary_label, facebook_url, about_heading, about_name, about_role_1, about_role_2, about_bio_1, about_bio_2)
        VALUES (1, :image_url, :hero_greeting, :hero_first_name, :hero_last_name, :hero_role, :hero_primary_label, :hero_secondary_label, :facebook_url, :about_heading, :about_name, :about_role_1, :about_role_2, :about_bio_1, :about_bio_2)'
    );
    $insert->execute([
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
    ]);
}

function seedSkillCategories(PDO $database): void
{
    $groups = [
        'Frontend' => ['HTML5', 'CSS3', 'JavaScript', 'React', 'Angular'],
        'Backend' => ['PHP', 'Laravel', 'Node.js', 'Python', 'Java', 'C++', 'C#'],
        'Database Management' => ['MySQL', 'PostgreSQL', 'MongoDB', 'SQL Server', 'SQL'],
        'Tools & Platforms' => ['Visual Studio Code', 'Git/GitHub', 'Figma', 'Adobe Creative Suite', 'Android Studio', 'Google Workspace'],
    ];

    $update = $database->prepare('UPDATE skills SET category = :category WHERE name = :name AND (category IS NULL OR category = \'\')');
    foreach ($groups as $category => $names) {
        foreach ($names as $name) {
            $update->execute(['category' => $category, 'name' => $name]);
        }
    }
    $database->exec("UPDATE skills SET category = 'Tools & Platforms' WHERE category IS NULL OR category = ''");
}

function seedDefaultBento(PDO $database): void
{
    $items = [
        ['experience', 'BS Computer Science — 3rd Year', 'Western Mindanao State University', 'Present', '', '', 1],
        ['experience', 'Junior Web Developer & Operations', 'ITMonsters Production Co.', '2025', '', '', 2],
        ['experience', 'OJT / Internship — Actively Seeking', 'Available for Software & Web Development Placement', '2026', '', '', 3],
        ['experience', 'Full-Stack & Database Projects', 'PHP, MySQL, JavaScript, React & Laravel', '2025', '', '', 4],
        ['experience', 'GDG on Campus Participant', 'Google Developer Groups', '2026', '', '', 5],
        ['experience', 'Foundational Programming', 'Python, Java, C++, C# & Android Studio', '2024', '', '', 6],
        ['certification', 'GDG on Campus', 'Google', '2026', '', '', 1],
        ['certification', 'Legacy Responsive Web Design V8', 'freeCodeCamp', '2025', '', '', 2],
        ['certification', 'BS Computer Science Coursework', 'SE, Web & Mobile Dev, Databases, Networking, AI/ML', 'WMSU', '', '', 3],
        ['goal', 'Grow into a well-rounded full-stack web and mobile developer through hands-on OJT and real-world software engineering.', '', '', '', '', 1],
        ['goal', 'Build reliable, database-driven applications that solve practical problems for teams and local businesses.', '', '', '', '', 2],
        ['gallery', 'Portrait', 'Andie Entong', '', 'assets/andie-entong.jpg', '', 1],
        ['gallery', 'YCb Company — NextUp', 'Digital queue & appointment platform', '2026', 'assets/ycb-company.png', 'https://ycb-company.netlify.app/', 2],
    ];

    $insert = $database->prepare(
        'INSERT INTO bento_items (section, title, subtitle, period, media_url, link_url, sort_order, visible)
        VALUES (:section, :title, :subtitle, :period, :media_url, :link_url, :sort_order, 1)'
    );
    foreach ($items as [$section, $title, $subtitle, $period, $mediaUrl, $linkUrl, $sortOrder]) {
        $insert->execute([
            'section' => $section,
            'title' => $title,
            'subtitle' => $subtitle,
            'period' => $period,
            'media_url' => $mediaUrl,
            'link_url' => $linkUrl,
            'sort_order' => $sortOrder,
        ]);
    }
}

function seedDefaultSkills(PDO $database): void
{
    $defaults = [
        ['Python', 'assets/icons/python.svg'],
        ['Java', 'assets/icons/java.svg'],
        ['C++', 'assets/icons/cplusplus.svg'],
        ['C#', 'assets/icons/csharp.svg'],
        ['JavaScript', 'assets/icons/javascript.svg'],
        ['PHP', 'assets/icons/php.svg'],
        ['SQL', 'assets/icons/sql.svg'],
        ['HTML5', 'assets/icons/html5.svg'],
        ['CSS3', 'assets/icons/css3.svg'],
        ['React', 'assets/icons/react.svg'],
        ['Angular', 'assets/icons/angular.svg'],
        ['Laravel', 'assets/icons/laravel.svg'],
        ['Node.js', 'assets/icons/nodejs.svg'],
        ['MySQL', 'assets/icons/mysql.svg'],
        ['PostgreSQL', 'assets/icons/postgresql.svg'],
        ['MongoDB', 'assets/icons/mongodb.svg'],
        ['SQL Server', 'assets/icons/sqlserver.svg'],
        ['Visual Studio Code', 'assets/icons/vscode.svg'],
        ['Git/GitHub', 'assets/icons/git.svg'],
        ['Figma', 'assets/icons/figma.svg'],
        ['Adobe Creative Suite', 'assets/icons/adobe.svg'],
        ['Android Studio', 'assets/icons/androidstudio.svg'],
        ['Google Workspace', 'assets/icons/google.svg'],
    ];

    $insert = $database->prepare(
        'INSERT INTO skills (name, icon, sort_order, visible) VALUES (:name, :icon, :sort_order, 1)'
    );
    foreach ($defaults as $index => [$name, $icon]) {
        $insert->execute([
            'name' => $name,
            'icon' => $icon,
            'sort_order' => $index + 1,
        ]);
    }
}

function seedSiteSettings(PDO $database): void
{
    $insert = $database->prepare(
        'INSERT INTO site_settings (
            id, nav_brand, nav_credit, menu_watermark, nav_cta_label,
            nav_home_label, nav_about_label, nav_projects_label, nav_skills_label, nav_contact_label,
            footer_brand, footer_role, footer_tagline,
            footer_detail_1_title, footer_detail_1_body,
            footer_detail_2_title, footer_detail_2_body, footer_copyright
        ) VALUES (
            1, :nav_brand, :nav_credit, :menu_watermark, :nav_cta_label,
            :nav_home_label, :nav_about_label, :nav_projects_label, :nav_skills_label, :nav_contact_label,
            :footer_brand, :footer_role, :footer_tagline,
            :footer_detail_1_title, :footer_detail_1_body,
            :footer_detail_2_title, :footer_detail_2_body, :footer_copyright
        )'
    );
    $insert->execute([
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
    ]);
}

function seedContactInfo(PDO $database): void
{
    $insert = $database->prepare(
        'INSERT INTO contact_info (id, intro, email, phone, location, github_url, linkedin_url)
        VALUES (1, :intro, :email, :phone, :location, :github_url, :linkedin_url)'
    );
    $insert->execute([
        'intro' => "I'm always interested in hearing about new opportunities and projects. Whether you have a question or want to discuss OJT opportunities, feel free to reach out.",
        'email' => 'ae202402928@wmsu.edu.ph',
        'phone' => '+63-928-483-3746',
        'location' => 'St. Ignatius Subdivision, Cotabato Rd, Brgy Tetuan, Zamboanga City',
        'github_url' => 'https://github.com/Mnlf48',
        'linkedin_url' => 'https://www.linkedin.com/in/andie-entong-b270643a8/',
    ]);
}

function seedResumeProjects(PDO $database): void
{
    $projects = [
        [
            'title' => 'SwapIt',
            'description' => 'A four-person web development project. I helped design and build its responsive interface.',
            'technologies' => ['HTML', 'CSS', 'JavaScript'],
            'source_url' => 'https://github.com/adaronairad/wd_finals',
        ],
        [
            'title' => 'IT Service Ticketing System',
            'description' => 'A web app for submitting and tracking support requests. Users can review ticket history, and admins can assign and prioritize tickets and view analytics.',
            'technologies' => ['PHP', 'MySQL', 'JavaScript', 'CSS'],
            'source_url' => 'https://github.com/Mnlf48/itfinal',
        ],
        [
            'title' => 'AcronoDroid',
            'description' => 'An Android app that helps beginners look up programming and computer science acronyms, with student-friendly explanations for common terms.',
            'technologies' => ['Android Studio', 'Java', 'Kotlin', 'XML'],
            'source_url' => 'https://github.com/emirjeremiah/AcronoDroid-Project',
        ],
    ];

    $lookup = $database->prepare(
        'SELECT title, source_url FROM projects WHERE title = :title OR source_url = :source_url'
    );
    $insert = $database->prepare(
        "INSERT INTO projects (title, description, technologies, live_url, source_url, published)
        VALUES (:title, :description, :technologies, '', :source_url, 1)"
    );

    foreach ($projects as $project) {
        $lookup->execute(['title' => $project['title'], 'source_url' => $project['source_url']]);
        foreach ($lookup->fetchAll() as $existing) {
            if ($existing['title'] === $project['title'] || $existing['source_url'] === $project['source_url']) {
                continue 2;
            }
        }

        $project['technologies'] = json_encode($project['technologies'], JSON_THROW_ON_ERROR);
        $insert->execute($project);
    }
}
