<?php
declare(strict_types=1);

namespace App\Test\TestCase\Middleware;

use App\Middleware\PendingSqlMaintenanceMiddleware;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\TestSuite\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class PendingSqlMaintenanceMiddlewareTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir() . '/orbit-pending-sql-' . uniqid('', true);
        mkdir($this->root . '/sql', 0700, true);
        file_put_contents($this->root . '/sql/1.sql', '-- Initial schema');
        file_put_contents($this->root . '/sql/2.sql', '-- New schema');
    }

    protected function tearDown(): void
    {
        foreach (glob($this->root . '/sql/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->root . '/sql');
        rmdir($this->root);

        parent::tearDown();
    }

    public function testReturnsMaintenancePageWhenSqlUpdateIsPending(): void
    {
        file_put_contents($this->root . '/sql/current.ini', "[database]\nversion = 1\n");

        $response = $this->middleware()->process(new ServerRequest(), $this->handler());

        $this->assertSame(503, $response->getStatusCode());
        $this->assertSame('300', $response->getHeaderLine('Retry-After'));
        $this->assertStringContainsString('Site en maintenance', (string)$response->getBody());
        $this->assertStringNotContainsString('update.php', (string)$response->getBody());
    }

    public function testReturnsMaintenancePageBeforeInitialSqlSetup(): void
    {
        $response = $this->middleware()->process(new ServerRequest(), $this->handler());

        $this->assertSame(503, $response->getStatusCode());
    }

    public function testContinuesWhenAllSqlUpdatesAreApplied(): void
    {
        file_put_contents($this->root . '/sql/current.ini', "[database]\nversion = 2\n");

        $response = $this->middleware()->process(new ServerRequest(), $this->handler());

        $this->assertSame(200, $response->getStatusCode());
    }

    private function middleware(): PendingSqlMaintenanceMiddleware
    {
        return new PendingSqlMaintenanceMiddleware($this->root);
    }

    private function handler(): RequestHandlerInterface
    {
        return new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Response(['status' => 200]);
            }
        };
    }
}
