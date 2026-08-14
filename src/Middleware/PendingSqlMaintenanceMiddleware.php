<?php
declare(strict_types=1);

namespace App\Middleware;

use Cake\Http\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Displays a maintenance page while database SQL updates are pending.
 */
class PendingSqlMaintenanceMiddleware implements MiddlewareInterface
{
    /**
     * @param string|null $root Application root, supplied by tests only.
     */
    public function __construct(private readonly ?string $root = null)
    {
    }

    /**
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // CLI commands do not serve HTTP requests. This also keeps command and test
        // execution independent from the environment-local sql/current.ini file.
        if ($this->root === null && PHP_SAPI === 'cli') {
            return $handler->handle($request);
        }

        if (!$this->hasPendingSqlUpdate()) {
            return $handler->handle($request);
        }

        $body = <<<'HTML'
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Site en maintenance</title>
    <style>
        body {
            align-items: center; background: #f5f7fa; color: #1f2933; display: flex;
            font-family: system-ui, sans-serif; justify-content: center; margin: 0; min-height: 100vh;
        }
        main {
            background: #fff; border-radius: 8px; box-shadow: 0 4px 18px #1f29331a;
            max-width: 480px; padding: 36px; text-align: center;
        }
        h1 { font-size: 1.5rem; margin-top: 0; }
        p { line-height: 1.5; margin-bottom: 0; }
    </style>
</head>
<body>
    <main>
        <h1>Site en maintenance</h1>
        <p>Nous effectuons actuellement une mise à jour. Le site sera de nouveau disponible très bientôt.</p>
    </main>
</body>
</html>
HTML;

        return (new Response())
            ->withStatus(503)
            ->withHeader('Content-Type', 'text/html; charset=UTF-8')
            ->withHeader('Retry-After', '300')
            ->withStringBody($body);
    }

    /**
     * Returns true when the locally recorded database version is not current.
     *
     * An unreadable or malformed status file is treated as maintenance to avoid
     * displaying application errors caused by an unknown database state.
     */
    private function hasPendingSqlUpdate(): bool
    {
        $root = $this->root ?? dirname(__DIR__, 2);
        $sqlDirectory = $root . DIRECTORY_SEPARATOR . 'sql';
        $currentFile = $sqlDirectory . DIRECTORY_SEPARATOR . 'current.ini';
        $versions = [];

        foreach (glob($sqlDirectory . DIRECTORY_SEPARATOR . '*.sql') ?: [] as $path) {
            $version = basename($path, '.sql');
            if (preg_match('/^[1-9][0-9]*$/', $version) === 1) {
                $versions[] = (int)$version;
            }
        }

        if ($versions === []) {
            return false;
        }

        if (!is_file($currentFile)) {
            return true;
        }

        $currentContents = file_get_contents($currentFile);
        if ($currentContents === false) {
            return true;
        }

        $matches = [];
        if (preg_match('/^version\\s*=\\s*([0-9]+)\\s*$/m', $currentContents, $matches) !== 1) {
            return true;
        }

        return max($versions) > (int)$matches[1];
    }
}
