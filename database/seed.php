<?php

declare(strict_types=1);

use Core\Database;
use Core\Env;

if (PHP_SAPI !== 'cli') {
    exit('This script can only be run from the command line.');
}

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/app/bootstrap.php';

Env::load(BASE_PATH . '/.env');

$username = Env::get('SEED_ADMIN_USERNAME', 'admin');
$password = Env::get('SEED_ADMIN_PASSWORD', '');
$fullname = Env::get('SEED_ADMIN_FULLNAME', 'مدیر سیستم');

if ($password === '') {
    echo 'SEED_ADMIN_PASSWORD is empty in .env' . PHP_EOL;
    exit(1);
}

$pdo = Database::connection();

$schemaFile = BASE_PATH . '/database/schema.sql';
if (is_file($schemaFile) && !tableExists($pdo, 'users')) {
    $schemaSql = (string) file_get_contents($schemaFile);
    $schemaSql = preg_replace('/^\xEF\xBB\xBF/', '', $schemaSql) ?? $schemaSql;
    foreach (splitSqlStatements($schemaSql) as $sql) {
        $pdo->exec($sql);
    }
    echo 'Tables created from schema.sql.' . PHP_EOL;
}

$check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = :username');
$check->execute(['username' => $username]);

if ((int) $check->fetchColumn() > 0) {
    echo 'Admin already exists, skipped.' . PHP_EOL;
} else {
    $insert = $pdo->prepare(
        'INSERT INTO users (username, password, fullname, role)
         VALUES (:username, :password, :fullname, :role)'
    );
    $insert->execute([
        'username' => $username,
        'password' => password_hash($password, PASSWORD_DEFAULT),
        'fullname' => $fullname,
        'role' => 'admin',
    ]);

    echo 'Admin created.' . PHP_EOL;
}

// ---------------------------------------------------------------------------
// Landing page defaults (see database/landing-defaults.json)
// ---------------------------------------------------------------------------

$defaultsFile = BASE_PATH . '/database/landing-defaults.json';

if (!is_file($defaultsFile)) {
    echo 'Landing defaults file not found: ' . $defaultsFile . PHP_EOL;
    exit(1);
}

try {
    $defaults = json_decode(
        (string) file_get_contents($defaultsFile),
        true,
        512,
        JSON_THROW_ON_ERROR
    );
} catch (JsonException $exception) {
    echo 'Invalid landing defaults JSON: ' . $exception->getMessage() . PHP_EOL;
    exit(1);
}

$infoDefaults = [
    'about' => $defaults['about']['description'] ?? null,
    'phone' => $defaults['contact']['phone'] ?? null,
    'email' => $defaults['contact']['email'] ?? null,
    'address' => $defaults['contact']['address'] ?? null,
];

if (!tableExists($pdo, 'info')) {
    echo 'Table info not found, skipped. Run database/schema.sql first.' . PHP_EOL;
} else {
    $info = $pdo->query(
        'SELECT info_id, about, phone, email, address FROM info ORDER BY info_id LIMIT 1'
    )->fetch();

    if ($info === false) {
        $statement = $pdo->prepare(
            'INSERT INTO info (about, phone, email, address)
             VALUES (:about, :phone, :email, :address)'
        );
        $statement->execute($infoDefaults);

        echo 'Info row created with default content.' . PHP_EOL;
    } elseif (isBlankInfo($info)) {
        $statement = $pdo->prepare(
            'UPDATE info
             SET about = :about, phone = :phone, email = :email, address = :address
             WHERE info_id = :info_id'
        );
        $statement->execute($infoDefaults + ['info_id' => $info['info_id']]);

        echo 'Info row filled with default content.' . PHP_EOL;
    } else {
        echo 'Info row already has content, skipped.' . PHP_EOL;
    }
}

$stats = $defaults['about']['stats'] ?? [];

if (!tableExists($pdo, 'statistics')) {
    echo 'Table statistics not found, skipped. Run database/schema.sql first.' . PHP_EOL;
} elseif (countRows($pdo, 'statistics') > 0) {
    echo 'Statistics already exist, skipped.' . PHP_EOL;
} else {
    $statement = $pdo->prepare(
        'INSERT INTO statistics (title, value) VALUES (:title, :value)'
    );

    foreach ($stats as $stat) {
        $statement->execute([
            'title' => (string) ($stat['label'] ?? ''),
            'value' => (string) ($stat['value'] ?? ''),
        ]);
    }

    echo count($stats) . ' statistics created.' . PHP_EOL;
}

$slides = $defaults['gallery']['slides'] ?? [];

if (!tableExists($pdo, 'slide_shows')) {
    echo 'Table slide_shows not found, skipped. Run database/schema.sql first.' . PHP_EOL;
} elseif (countRows($pdo, 'slide_shows') > 0) {
    echo 'Slides already exist, skipped.' . PHP_EOL;
} else {
    $statement = $pdo->prepare(
        'INSERT INTO slide_shows (title, description, img_url)
         VALUES (:title, :description, :img_url)'
    );

    foreach ($slides as $slide) {
        $statement->execute([
            'title' => (string) ($slide['title'] ?? ''),
            'description' => $slide['description'] ?? null,
            'img_url' => $slide['image'] ?? null,
        ]);
    }

    echo count($slides) . ' slides created.' . PHP_EOL;
}

$articles = $defaults['articles']['items'] ?? [];

if (!tableExists($pdo, 'new_content')) {
    echo 'Table new_content not found, skipped. Run database/schema.sql first.' . PHP_EOL;
} elseif (countRows($pdo, 'new_content') > 0) {
    echo 'Contents already exist, skipped.' . PHP_EOL;
} else {
    $statement = $pdo->prepare(
        'INSERT INTO new_content (title, description, img_url, created_at)
         VALUES (:title, :description, :img_url, :created_at)'
    );

    foreach ($articles as $article) {
        $statement->execute([
            'title' => (string) ($article['title'] ?? ''),
            'description' => $article['excerpt'] ?? null,
            'img_url' => $article['image'] ?? null,
            'created_at' => normalizeDate($article['publishedAt'] ?? null),
        ]);
    }

    echo count($articles) . ' contents created.' . PHP_EOL;
}

$professors = $defaults['instructors']['items'] ?? [];

if (!tableExists($pdo, 'professors')) {
    echo 'Table professors not found, skipped. Run database/schema.sql first.' . PHP_EOL;
} elseif (countRows($pdo, 'professors') > 0) {
    echo 'Professors already exist, skipped.' . PHP_EOL;
} else {
    $statement = $pdo->prepare(
        'INSERT INTO professors (name, skill, about, img_url)
         VALUES (:name, :skill, :about, :img_url)'
    );

    foreach ($professors as $professor) {
        $statement->execute([
            'name' => (string) ($professor['name'] ?? ''),
            'skill' => $professor['role'] ?? null,
            'about' => $professor['bio'] ?? null,
            'img_url' => $professor['image'] ?? null,
        ]);
    }

    echo count($professors) . ' professors created.' . PHP_EOL;
}

echo 'Seed finished.' . PHP_EOL;

function tableExists(PDO $pdo, string $table): bool
{
    $statement = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = :table'
    );
    $statement->execute(['table' => $table]);

    return (int) $statement->fetchColumn() > 0;
}

function countRows(PDO $pdo, string $table): int
{
    return (int) $pdo->query('SELECT COUNT(*) FROM `' . $table . '`')->fetchColumn();
}

function isBlankInfo(array $info): bool
{
    foreach (['about', 'phone', 'email', 'address'] as $field) {
        if (trim((string) ($info[$field] ?? '')) !== '') {
            return false;
        }
    }

    return true;
}

function normalizeDate(?string $value): string
{
    if ($value === null || trim($value) === '') {
        return date('Y-m-d H:i:s');
    }

    function splitSqlStatements(string $sql): array
    {
        $lines = preg_split('/\R/', $sql) ?: [];
        $filtered = array_filter(
            $lines,
            static fn (string $line): bool => !preg_match('/^\s*--/', $line)
        );
        $parts = explode(';', implode("\n", $filtered));
        $statements = [];

        foreach ($parts as $part) {
            $trimmed = trim($part);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
        }

        return $statements;
    }

    try {
        return (new DateTimeImmutable($value))->format('Y-m-d H:i:s');
    } catch (Exception) {
        return date('Y-m-d H:i:s');
    }
}
