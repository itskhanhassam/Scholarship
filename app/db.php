<?php
function db(): PDO
{
    static $pdo;
    if ($pdo) return $pdo;
    $pdo = new PDO(config('db_dsn'), config('db_user'), config('db_pass'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $sqlite = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
    if ($sqlite) $pdo->exec('PRAGMA foreign_keys = ON');
    try {
        $version = (int) $pdo->query("SELECT value FROM meta WHERE name = 'schema'")->fetchColumn();
    } catch (PDOException) {
        $version = 0;
    }
    if ($version < SCHEMA) migrate($pdo, $sqlite, $version);
    return $pdo;
}

const SCHEMA = 3;
/** Brings an empty or older database up to date. To change a table later: raise SCHEMA and add an "if ($from < 2)" step. */
function migrate(PDO $pdo, bool $sqlite, int $from): void
{
    try { $pdo->query('SELECT 1 FROM login_attempts LIMIT 1'); $fresh = false; } catch (PDOException) { $fresh = true; create_tables($pdo, $sqlite); }
    if ($from < 1) {
        foreach (['scholarships', 'colleges', 'guides'] as $t) {
            add_column($pdo, $t, "seo_title VARCHAR(190) NOT NULL DEFAULT ''");
            add_column($pdo, $t, "seo_description VARCHAR(300) NOT NULL DEFAULT ''");
        }
        add_column($pdo, 'guides', 'faq TEXT');
        add_column($pdo, 'guides', 'created_at DATETIME NULL');
        add_column($pdo, 'colleges', 'acceptance_rate INT NOT NULL DEFAULT 0');
        add_column($pdo, 'colleges', 'graduation_rate INT NOT NULL DEFAULT 0');
        $pdo->exec('UPDATE guides SET created_at = updated_at WHERE created_at IS NULL');
        $id = $sqlite ? 'id INTEGER PRIMARY KEY AUTOINCREMENT' : 'id INT AUTO_INCREMENT PRIMARY KEY';
        $end = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
        $pdo->exec("CREATE TABLE IF NOT EXISTS landing ($id, path VARCHAR(190) NOT NULL UNIQUE, title VARCHAR(190) NOT NULL DEFAULT '', intro TEXT, body TEXT, faq TEXT,
            seo_title VARCHAR(190) NOT NULL DEFAULT '', seo_description VARCHAR(300) NOT NULL DEFAULT '', published INT NOT NULL DEFAULT 1, updated_at DATETIME NOT NULL)$end");
        foreach (['idx_open ON scholarships (published, deadline)', 'idx_tag ON scholarship_tags (type, value)'] as $x) try { $pdo->exec("CREATE INDEX $x"); } catch (PDOException) { /* already there */ }
        $pdo->exec("CREATE TABLE IF NOT EXISTS meta (name VARCHAR(60) PRIMARY KEY, value VARCHAR(190) NOT NULL)$end");
        if (config('seed_samples')) {
            require_once __DIR__ . '/seed.php';
            if ($fresh) seed_samples($pdo);
            seed_guides($pdo);
        }
    }
    if ($from < 2) foreach (['scholarships', 'colleges', 'guides'] as $t) add_column($pdo, $t, "image VARCHAR(500) NOT NULL DEFAULT ''");
    if ($from < 3 && config('seed_samples')) {
        $st = $pdo->prepare('INSERT INTO colleges (slug, name, city, state, type, students, tuition, housing, books, average_aid, acceptance_rate, graduation_rate, website, image, seo_title, overview, updated_at) VALUES (' . implode(',', array_fill(0, 17, '?')) . ')');
        $has = $pdo->prepare('SELECT COUNT(*) FROM colleges WHERE slug = ?');
        foreach (require __DIR__ . '/colleges.php' as $c) {
            $has->execute([$c[0]]);
            if (!$has->fetchColumn()) $st->execute([...$c, now()]);
        }
    }
    $pdo->exec("DELETE FROM meta WHERE name = 'schema'");
    $pdo->prepare("INSERT INTO meta (name, value) VALUES ('schema', ?)")->execute([SCHEMA]);
}
function add_column(PDO $pdo, string $table, string $definition): void
{
    try { $pdo->query('SELECT ' . strtok($definition, ' ') . " FROM $table LIMIT 1"); } catch (PDOException) { $pdo->exec("ALTER TABLE $table ADD COLUMN $definition"); }
}

function create_tables(PDO $pdo, bool $sqlite): void
{
    $id = $sqlite ? 'id INTEGER PRIMARY KEY AUTOINCREMENT' : 'id INT AUTO_INCREMENT PRIMARY KEY';
    $end = $sqlite ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    $tables = [
        "users ($id, name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, is_admin INT NOT NULL DEFAULT 0,
            level VARCHAR(60) NOT NULL DEFAULT '', major VARCHAR(60) NOT NULL DEFAULT '', state VARCHAR(60) NOT NULL DEFAULT '', backgrounds TEXT, created_at DATETIME NOT NULL)",
        "scholarships ($id, slug VARCHAR(190) NOT NULL UNIQUE, title VARCHAR(190) NOT NULL, provider VARCHAR(190) NOT NULL,
            amount INT NOT NULL DEFAULT 0, amount_note VARCHAR(60) NOT NULL DEFAULT '', awards INT NOT NULL DEFAULT 1,
            open_date DATE NULL, deadline DATE NULL, summary VARCHAR(300) NOT NULL DEFAULT '', overview TEXT, eligibility TEXT,
            essay_required INT NOT NULL DEFAULT 0, essay_prompt TEXT, essay_words INT NOT NULL DEFAULT 0,
            apply_url VARCHAR(500) NOT NULL DEFAULT '', verified INT NOT NULL DEFAULT 0, exclusive INT NOT NULL DEFAULT 0, sponsored INT NOT NULL DEFAULT 0,
            featured INT NOT NULL DEFAULT 0, published INT NOT NULL DEFAULT 1, is_sample INT NOT NULL DEFAULT 0, clicks INT NOT NULL DEFAULT 0, updated_at DATETIME NOT NULL)",
        "scholarship_tags (scholarship_id INT NOT NULL, type VARCHAR(20) NOT NULL, value VARCHAR(60) NOT NULL, PRIMARY KEY (scholarship_id, type, value),
            FOREIGN KEY (scholarship_id) REFERENCES scholarships(id) ON DELETE CASCADE)",
        "colleges ($id, slug VARCHAR(190) NOT NULL UNIQUE, name VARCHAR(190) NOT NULL, city VARCHAR(100) NOT NULL DEFAULT '', state VARCHAR(60) NOT NULL DEFAULT '',
            type VARCHAR(60) NOT NULL DEFAULT '', students INT NOT NULL DEFAULT 0, tuition INT NOT NULL DEFAULT 0, housing INT NOT NULL DEFAULT 0, books INT NOT NULL DEFAULT 0,
            average_aid INT NOT NULL DEFAULT 0, website VARCHAR(500) NOT NULL DEFAULT '', overview TEXT, published INT NOT NULL DEFAULT 1, is_sample INT NOT NULL DEFAULT 0, updated_at DATETIME NOT NULL)",
        "guides ($id, slug VARCHAR(190) NOT NULL UNIQUE, title VARCHAR(190) NOT NULL, topic VARCHAR(60) NOT NULL, summary VARCHAR(300) NOT NULL DEFAULT '', author VARCHAR(120) NOT NULL DEFAULT '',
            body TEXT, published INT NOT NULL DEFAULT 1, is_sample INT NOT NULL DEFAULT 0, updated_at DATETIME NOT NULL)",
        "winners ($id, name VARCHAR(120) NOT NULL, scholarship VARCHAR(190) NOT NULL, cycle VARCHAR(60) NOT NULL DEFAULT '', quote TEXT, photo_url VARCHAR(500) NOT NULL DEFAULT '', published INT NOT NULL DEFAULT 1, updated_at DATETIME NOT NULL)",
        "saved (user_id INT NOT NULL, scholarship_id INT NOT NULL, PRIMARY KEY (user_id, scholarship_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (scholarship_id) REFERENCES scholarships(id) ON DELETE CASCADE)",
        "applications ($id, user_id INT NOT NULL, scholarship_id INT NOT NULL, essay TEXT, status VARCHAR(20) NOT NULL DEFAULT 'Submitted', created_at DATETIME NOT NULL, UNIQUE (user_id, scholarship_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY (scholarship_id) REFERENCES scholarships(id) ON DELETE CASCADE)",
        "messages ($id, kind VARCHAR(20) NOT NULL, name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL, url VARCHAR(500) NOT NULL DEFAULT '', body TEXT, created_at DATETIME NOT NULL)",
        "login_attempts ($id, ip VARCHAR(64) NOT NULL, email VARCHAR(190) NOT NULL, attempted_at DATETIME NOT NULL)",
    ];
    foreach ($tables as $t) $pdo->exec("CREATE TABLE IF NOT EXISTS $t$end");
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }

// $table and the keys of $data come from our own code only, never from the visitor.
function insert(string $table, array $data): int
{
    $cols = array_keys($data);
    q("INSERT INTO $table (" . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($data));
    return (int) db()->lastInsertId();
}
function update(string $table, int $id, array $data): void
{
    q("UPDATE $table SET " . implode(',', array_map(fn($c) => "$c = ?", array_keys($data))) . ' WHERE id = ?', [...array_values($data), $id]);
}
/** A web address nothing else in the table uses. */
function free_slug(string $table, string $name): string
{
    $base = $slug = substr(slugify($name), 0, 180);
    for ($n = 2; row("SELECT id FROM $table WHERE slug = ?", [$slug]); $n++) $slug = "$base-$n";
    return $slug;
}
function now(): string { return date('Y-m-d H:i:s'); }
