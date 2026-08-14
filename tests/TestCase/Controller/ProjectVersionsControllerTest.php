<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Cake\TestSuite\IntegrationTestTrait;
use Cake\TestSuite\TestCase;

/**
 * App\Controller\ProjectVersionsController Test Case
 *
 * @link \App\Controller\ProjectVersionsController
 */
class ProjectVersionsControllerTest extends TestCase
{
    use IntegrationTestTrait;

    /**
     * Fixtures
     *
     * @var array<string>
     */
    protected array $fixtures = [
        'app.Users',
        'app.UserPermissions',
        'app.Departments',
        'app.Services',
        'app.Teams',
        'app.Projects',
        'app.ProjectVersions',
        'app.Roles',
        'app.Activities',
        'app.ActivityRoleLoads',
        'app.Milestones',
        'app.PublicationReports',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->session(['Orbit.authenticatedUserId' => 1]);
    }

    /**
     * Test index method
     *
     * @return void
     * @link \App\Controller\ProjectVersionsController::index()
     */
    public function testIndex(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test view method
     *
     * @return void
     * @link \App\Controller\ProjectVersionsController::view()
     */
    public function testView(): void
    {
        $this->get('/project-versions/view/1');

        $this->assertResponseOk();
        $this->assertResponseContains('Workpackage / Task');
        $this->assertResponseContains('data-project-version-switch');
        $this->assertResponseContains('Exporter Excel');
        $this->assertResponseContains('aria-label="Export"');
    }

    public function testExportDownloadsAnExcelWorkbook(): void
    {
        $this->get('/project-versions/export/1?grid_years_before=1&grid_years_after=2');

        $this->assertResponseOk();
        $this->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertHeaderContains('Content-Disposition', '.xlsx');
        $contents = (string)$this->_response->getBody();
        $this->assertStringStartsWith('PK', $contents);

        $filename = tempnam(sys_get_temp_dir(), 'orbit-test-xlsx-');
        $this->assertNotFalse($filename);
        file_put_contents($filename, $contents);
        $archive = new \ZipArchive();
        try {
            $this->assertTrue($archive->open($filename) === true);
            $this->assertStringContainsString('name="Planning"', (string)$archive->getFromName('xl/workbook.xml'));
            $planning = (string)$archive->getFromName('xl/worksheets/sheet2.xml');
            $this->assertStringContainsString('Charge total', $planning);
            $this->assertStringContainsString('Charge restant', $planning);
            $this->assertStringContainsString('Charge possible', $planning);
            $this->assertStringContainsString('Lorem ipsum dolor sit amet', $planning);
        } finally {
            $archive->close();
            unlink($filename);
        }
    }

    /**
     * Test add method
     *
     * @return void
     * @link \App\Controller\ProjectVersionsController::add()
     */
    public function testAdd(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test edit method
     *
     * @return void
     * @link \App\Controller\ProjectVersionsController::edit()
     */
    public function testEdit(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }

    /**
     * Test delete method
     *
     * @return void
     * @link \App\Controller\ProjectVersionsController::delete()
     */
    public function testDelete(): void
    {
        $this->markTestIncomplete('Not implemented yet.');
    }
}
