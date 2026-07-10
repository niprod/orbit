<?php
declare(strict_types=1);

use Cake\Datasource\ConnectionManager;

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/config/bootstrap.php';

$root = dirname(__DIR__);
$sqlDir = $root . DIRECTORY_SEPARATOR . 'sql';
$currentFile = $sqlDir . DIRECTORY_SEPARATOR . 'current.ini';
$messages = [];
$errors = [];
$executed = [];

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function addMessage(array &$messages, string $type, string $text): void
{
    $messages[] = ['type' => $type, 'text' => $text];
}

function projectChecks(string $root, PDO $pdo): array
{
    $checks = [];
    $checks[] = ['CakePHP vendor autoload', is_file($root . '/vendor/autoload.php')];
    $checks[] = ['CakePHP app config', is_file($root . '/config/app.php')];
    $hasEnvironmentConfig = is_file($root . '/config/app_local.php')
        || is_file($root . '/config/app_production.php');
    $checks[] = ['CakePHP environment config', $hasEnvironmentConfig];
    $checks[] = ['tmp directory writable', is_writable($root . '/tmp')];
    $checks[] = ['logs directory writable', is_writable($root . '/logs')];

    try {
        $version = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
        $checks[] = ['MySQL connection', $version !== '', $version];
    } catch (Throwable $exception) {
        $checks[] = ['MySQL connection', false, $exception->getMessage()];
    }

    return $checks;
}

function cakePdo(): PDO
{
    $connection = ConnectionManager::get('default');
    $config = $connection->config();

    $host = (string)($config['host'] ?? 'localhost');
    $port = (string)($config['port'] ?? '3306');
    $database = (string)($config['database'] ?? '');
    $encoding = (string)($config['encoding'] ?? 'utf8mb4');
    $username = (string)($config['username'] ?? '');
    $password = (string)($config['password'] ?? '');
    $socket = (string)($config['unix_socket'] ?? '');

    if ($database === '') {
        throw new RuntimeException('CakePHP datasource "default" has no database configured.');
    }

    if ($socket !== '') {
        $dsn = sprintf('mysql:unix_socket=%s;dbname=%s;charset=%s', $socket, $database, $encoding);
    } else {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $database, $encoding);
    }

    return new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
    ]);
}

function databaseTableCount(PDO $pdo): int
{
    $sql = 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()';

    return (int)$pdo->query($sql)->fetchColumn();
}

function readCurrentVersion(string $currentFile): ?int
{
    if (!is_file($currentFile)) {
        return null;
    }

    $data = parse_ini_file($currentFile, true);
    if (!is_array($data)) {
        throw new RuntimeException('Unable to read sql/current.ini.');
    }

    $version = $data['database']['version'] ?? null;
    if ($version === null || !is_numeric($version)) {
        throw new RuntimeException('sql/current.ini does not contain database.version.');
    }

    return (int)$version;
}

function writeCurrentVersion(string $currentFile, int $version): void
{
    $content = "[database]\n";
    $content .= 'version = ' . $version . "\n";
    $content .= 'updated_at = "' . date(DATE_ATOM) . '"' . "\n";

    if (file_put_contents($currentFile, $content, LOCK_EX) === false) {
        throw new RuntimeException('Unable to write sql/current.ini.');
    }
}

/**
 * @return array<int, string>
 */
function sqlFiles(string $sqlDir): array
{
    $files = [];
    foreach (glob($sqlDir . DIRECTORY_SEPARATOR . '*.sql') ?: [] as $path) {
        $name = basename($path, '.sql');
        if (preg_match('/^[1-9][0-9]*$/', $name) !== 1) {
            continue;
        }
        $files[(int)$name] = $path;
    }
    ksort($files, SORT_NUMERIC);

    return $files;
}

function applySqlFile(PDO $pdo, string $path): void
{
    $sql = trim((string)file_get_contents($path));
    if ($sql === '') {
        return;
    }

    $pdo->exec($sql);
}

try {
    if (!is_dir($sqlDir)) {
        throw new RuntimeException('Missing sql directory.');
    }

    $pdo = cakePdo();
    $checks = projectChecks($root, $pdo);
    $tableCount = databaseTableCount($pdo);
    $currentVersion = readCurrentVersion($currentFile);
    $files = sqlFiles($sqlDir);
    $latestVersion = $files === [] ? 0 : max(array_keys($files));
    $effectiveCurrent = $currentVersion ?? 0;
    $pending = array_filter(
        $files,
        static fn (int $version): bool => $version > $effectiveCurrent,
        ARRAY_FILTER_USE_KEY
    );

    if ($currentVersion !== null && $currentVersion > $latestVersion) {
        throw new RuntimeException('Current database version is greater than latest SQL file.');
    }

    $isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    $confirmedInitial = ($_POST['confirm_initial'] ?? '') === '1';

    if ($isPost) {
        if ($currentVersion === null && $tableCount > 0 && !$confirmedInitial) {
            throw new RuntimeException('Confirmation required before initializing a non-empty database.');
        }

        foreach ($checks as $check) {
            if ($check[1] !== true) {
                throw new RuntimeException('Project configuration check failed: ' . $check[0]);
            }
        }

        if (!is_writable($sqlDir)) {
            throw new RuntimeException('sql directory must be writable to update current.ini.');
        }

        foreach ($pending as $version => $path) {
            applySqlFile($pdo, $path);
            writeCurrentVersion($currentFile, (int)$version);
            $executed[] = basename($path);
        }

        if ($pending === [] && $currentVersion === null) {
            writeCurrentVersion($currentFile, $latestVersion);
        }

        $currentVersion = readCurrentVersion($currentFile);
        $effectiveCurrent = $currentVersion ?? 0;
        $pending = array_filter(
            $files,
            static fn (int $version): bool => $version > $effectiveCurrent,
            ARRAY_FILTER_USE_KEY
        );

        addMessage($messages, 'success', 'Database update completed.');
    }
} catch (Throwable $exception) {
    $errors[] = $exception->getMessage();
    $checks = $checks ?? [];
    $tableCount = $tableCount ?? null;
    $currentVersion = $currentVersion ?? null;
    $files = $files ?? [];
    $latestVersion = $latestVersion ?? 0;
    $pending = $pending ?? [];
}

$needsInitialConfirmation = $currentVersion === null && ($tableCount ?? 0) > 0;
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Orbit update</title>
    <style>
        body { font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; margin: 32px; color: #1f2933; }
        main { max-width: 920px; }
        h1 { font-size: 28px; margin-bottom: 8px; }
        h2 { font-size: 18px; margin-top: 28px; }
        table { border-collapse: collapse; width: 100%; margin-top: 10px; }
        th, td { border-bottom: 1px solid #dde3ea; padding: 8px 10px; text-align: left; }
        th { background: #f5f7fa; }
        .notice { padding: 12px 14px; border-radius: 6px; margin: 12px 0; }
        .success { background: #e7f7ed; border: 1px solid #9bd3ad; }
        .error { background: #fdecea; border: 1px solid #e0a19a; }
        .warning { background: #fff6df; border: 1px solid #e7c66b; }
        .ok { color: #1f7a45; font-weight: 600; }
        .ko { color: #b42318; font-weight: 600; }
        code { background: #eef2f6; padding: 2px 4px; border-radius: 4px; }
        button { background: #1f5eff; border: 0; border-radius: 6px; color: white; cursor: pointer; font-weight: 700; padding: 10px 14px; }
        button:disabled { background: #9aa6b2; cursor: not-allowed; }
    </style>
</head>
<body>
<main>
    <h1>Orbit database update</h1>
    <p>Applique les fichiers SQL incrémentaux depuis <code>sql/</code> en utilisant la configuration datasource CakePHP.</p>

    <?php foreach ($messages as $message): ?>
        <div class="notice <?= h($message['type']) ?>"><?= h($message['text']) ?></div>
    <?php endforeach; ?>

    <?php foreach ($errors as $error): ?>
        <div class="notice error"><?= h($error) ?></div>
    <?php endforeach; ?>

    <h2>Etat</h2>
    <table>
        <tr><th>Elément</th><th>Valeur</th></tr>
        <tr><td>Version courante</td><td><?= $currentVersion === null ? 'Aucune' : h((string)$currentVersion) ?></td></tr>
        <tr><td>Dernière version disponible</td><td><?= h((string)$latestVersion) ?></td></tr>
        <tr><td>Tables détectées</td><td><?= h((string)($tableCount ?? 'inconnu')) ?></td></tr>
        <tr><td>Fichier courant</td><td><code><?= h($currentFile) ?></code></td></tr>
    </table>

    <h2>Vérifications CakePHP</h2>
    <table>
        <tr><th>Vérification</th><th>Statut</th><th>Détail</th></tr>
        <?php foreach ($checks as $check): ?>
            <tr>
                <td><?= h((string)$check[0]) ?></td>
                <td class="<?= $check[1] ? 'ok' : 'ko' ?>"><?= $check[1] ? 'OK' : 'Erreur' ?></td>
                <td><?= h((string)($check[2] ?? '')) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <h2>Scripts en attente</h2>
    <?php if ($pending === []): ?>
        <p>Aucun script SQL en attente.</p>
    <?php else: ?>
        <table>
            <tr><th>Version</th><th>Fichier</th></tr>
            <?php foreach ($pending as $version => $path): ?>
                <tr><td><?= h((string)$version) ?></td><td><code><?= h(basename($path)) ?></code></td></tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <?php if ($executed !== []): ?>
        <h2>Scripts exécutés</h2>
        <ul>
            <?php foreach ($executed as $file): ?>
                <li><code><?= h($file) ?></code></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($needsInitialConfirmation): ?>
        <div class="notice warning">
            Aucune version courante n'a été détectée, mais la base n'est pas vide.
            Confirme le premier lancement uniquement si cette base doit être gérée par Orbit.
        </div>
    <?php endif; ?>

    <form method="post">
        <?php if ($needsInitialConfirmation): ?>
            <p>
                <label>
                    <input type="checkbox" name="confirm_initial" value="1" required>
                    Je confirme le premier lancement sur une base non vide.
                </label>
            </p>
        <?php endif; ?>
        <button type="submit">Installer / mettre à jour</button>
    </form>
</main>
</body>
</html>
