<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\Project;
use App\Model\Entity\ProjectVersion;
use App\Model\Entity\User;
use App\Model\Entity\UserPermission;
use Cake\Controller\Controller;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\Http\Response;
use Cake\Http\Exception\ForbiddenException;
use Cake\ORM\Query\SelectQuery;

/**
 * Application Controller
 *
 * Add your application-wide methods in the class below, your controllers
 * will inherit them.
 *
 * @link https://book.cakephp.org/5/en/controllers.html#the-app-controller
 */
class AppController extends Controller
{
    public const CURRENT_USER_SESSION_KEY = 'Orbit.authenticatedUserId';
    public const IMPERSONATED_USER_SESSION_KEY = 'Orbit.impersonatedUserId';

    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $controller = (string)$this->request->getParam('controller');
        $action = (string)$this->request->getParam('action');
        if ($controller === 'Session' && in_array($action, ['login', 'identify', 'changeEmail', 'chooseMethod', 'requestCode', 'verifyCode', 'setupAdmin', 'webauthnOptions', 'webauthnVerify'], true)) {
            return;
        }
        if ($this->currentUser() === null) {
            $event->setResult($this->redirect([
                'controller' => 'Session',
                'action' => 'login',
                '?' => ['redirect' => $this->request->getRequestTarget()],
            ]));
        }
    }

    private ?User $currentUserCache = null;

    private ?UserPermission $currentPermissionCache = null;

    /** @var array{all: bool, departments: array<int, int>, services: array<int, int>}|null */
    private ?array $projectAccessScopesCache = null;

    /**
     * Initialization hook method.
     *
     * Use this method to add common initialization code like loading components.
     *
     * e.g. `$this->loadComponent('FormProtection');`
     *
     * @return void
     */
    public function initialize(): void
    {
        parent::initialize();

        $this->loadComponent('Flash');

        /*
         * Enable the following component for recommended CakePHP form protection settings.
         * see https://book.cakephp.org/5/en/controllers/components/form-protection.html
         */
        //$this->loadComponent('FormProtection');
    }

    public function beforeRender(EventInterface $event): void
    {
        parent::beforeRender($event);

        $this->set([
            'orbitUsers' => $this->userSelectOptions(),
            'orbitCurrentUser' => $this->currentUser(),
            'orbitCurrentPermission' => $this->currentPermission(),
            'orbitCanAdmin' => $this->canAdminister(),
            'orbitAuthenticatedAdmin' => $this->authenticatedUserIsAdmin(),
            'orbitCanManageDepartment' => $this->canManageAnyDepartment(),
            'orbitProjectOverviewAccess' => $this->projectOverviewAccess(),
        ]);

    }

    /**
     * @return array<int, string>
     */
    protected function userSelectOptions(): array
    {
        $users = [];
        foreach ($this->fetchTable('Users')->find()->orderBy(['first_name' => 'ASC', 'last_name' => 'ASC'])->all() as $user) {
            $users[(int)$user->id] = trim($user->first_name . ' ' . $user->last_name) . ' <' . $user->email . '>';
        }

        return $users;
    }

    /**
     * Returns filters from the request or restores the last values stored in session.
     *
     * @param array<int, string> $fields Allowed filter field names.
     * @return array<string, string>
     */
    protected function rememberedFilters(string $key, array $fields): array
    {
        $session = $this->request->getSession();
        $sessionKey = 'Orbit.filters.' . $key;
        if ($this->request->getQuery('reset_filters') !== null) {
            $session->delete($sessionKey);

            return [];
        }

        $query = $this->request->getQueryParams();
        $hasRequestedFilters = false;
        $filters = [];
        foreach ($fields as $field) {
            if (!array_key_exists($field, $query)) {
                continue;
            }
            $hasRequestedFilters = true;
            $filters[$field] = is_scalar($query[$field]) ? trim((string)$query[$field]) : '';
        }
        if ($hasRequestedFilters) {
            $session->write($sessionKey, $filters);

            return $filters;
        }

        $storedFilters = $session->read($sessionKey, []);
        if (!is_array($storedFilters)) {
            return [];
        }

        return array_filter(
            $storedFilters,
            static fn(mixed $value, mixed $filterKey): bool => in_array($filterKey, $fields, true) && is_string($value),
            ARRAY_FILTER_USE_BOTH,
        );
    }

    protected function currentUserId(): ?int
    {
        $session = $this->request->getSession();
        $value = $session->read(self::CURRENT_USER_SESSION_KEY);
        $impersonated = $session->read(self::IMPERSONATED_USER_SESSION_KEY);
        if ($impersonated !== null && $this->authenticatedUserIsAdmin()) {
            $value = $impersonated;
        }

        return $value === null ? null : (int)$value;
    }

    protected function currentUser(): ?User
    {
        if ($this->currentUserCache !== null) {
            return $this->currentUserCache;
        }

        $userId = $this->currentUserId();
        if ($userId === null) {
            return null;
        }

        $this->currentUserCache = $this->fetchTable('Users')->find()
            ->where(['Users.id' => $userId])
            ->first();

        return $this->currentUserCache;
    }

    protected function currentPermission(): ?UserPermission
    {
        if ($this->currentPermissionCache !== null) {
            return $this->currentPermissionCache;
        }

        $currentUser = $this->currentUser();
        if ($currentUser === null) {
            return null;
        }

        $this->currentPermissionCache = $this->fetchTable('UserPermissions')->find()
            ->where(['UserPermissions.user_id' => $currentUser->id])
            ->contain(['Departments', 'Services' => ['Departments']])
            ->first();

        return $this->currentPermissionCache;
    }

    protected function canAdminister(): bool
    {
        $permission = $this->currentPermission();

        return $permission !== null && $permission->role === 'admin';
    }

    protected function authenticatedUserIsAdmin(): bool
    {
        $id = $this->request->getSession()->read(self::CURRENT_USER_SESSION_KEY);
        return $id !== null && $this->fetchTable('UserPermissions')->exists(['user_id' => (int)$id, 'role' => 'admin']);
    }

    protected function requireAdminAccess(?string $message = null): ?Response
    {
        if ($this->canAdminister()) {
            return null;
        }

        $this->Flash->error($message ?? __('This action is reserved for administrators.'));

        return $this->redirect(['controller' => 'Projects', 'action' => 'index']);
    }

    protected function canViewProject(EntityInterface|array|Project $project): bool
    {
        if ($this->projectIsDeleted($project)) {
            return false;
        }

        if (!$this->canAdminister() && !$this->projectHasPublishedVersion($project) && !$this->isProjectResponsible($project)) {
            return false;
        }

        return $this->canAccessProject($project, false);
    }

    protected function canManageProject(EntityInterface|array|Project $project): bool
    {
        if ($this->projectIsDeleted($project)) {
            return false;
        }

        $data = $project instanceof EntityInterface ? $project->toArray() : $project;
        if (!empty($data['id']) && ($data['status'] ?? null) !== 'active') {
            return false;
        }

        return $this->canAccessProject($project, true);
    }

    protected function canManageTeam(EntityInterface|array $team): bool
    {
        if ($this->canAdminister()) {
            return true;
        }

        $userId = $this->currentUserId();
        if ($userId === null) {
            return false;
        }

        return $this->userManagesTeamScope($userId, $team);
    }

    protected function canManageAnyDepartment(): bool
    {
        if ($this->canAdminister()) {
            return true;
        }

        $permission = $this->currentPermission();
        $userId = $this->currentUserId();

        if ($permission === null || $permission->role !== 'manager' || $userId === null) {
            return false;
        }

        return $this->fetchTable('Departments')->exists(['responsible_user_id' => $userId]);
    }

    protected function canManageDepartmentRoles(int $departmentId): bool
    {
        if ($this->canAdminister()) {
            return true;
        }

        if (!$this->canManageAnyDepartment()) {
            return false;
        }

        $userId = $this->currentUserId();

        return $userId !== null && $this->fetchTable('Departments')->exists([
            'id' => $departmentId,
            'responsible_user_id' => $userId,
        ]);
    }

    protected function canFillResourceGrid(): bool
    {
        if ($this->canAdminister()) {
            return true;
        }

        $permission = $this->currentPermission();
        $userId = $this->currentUserId();
        if ($permission === null || $permission->role !== 'manager' || $userId === null) {
            return false;
        }

        return $this->fetchTable('Departments')->exists(['responsible_user_id' => $userId])
            || $this->fetchTable('Services')->exists(['responsible_user_id' => $userId]);
    }

    protected function canViewProjectVersion(ProjectVersion $projectVersion): bool
    {
        $project = $projectVersion->project ?? $this->fetchTable('Projects')->get(
            $projectVersion->project_id,
            contain: ['Teams' => ['Departments', 'Services' => ['Departments']], 'Departments', 'Services']
        );

        return $this->canViewProject($project);
    }

    protected function projectAccessDeniedResponse(EntityInterface|array|Project $project, ?string $message = null): ?Response
    {
        if ($this->canViewProject($project)) {
            return null;
        }

        $this->Flash->error($message ?? __('You do not have access to this project.'));

        return $this->redirect(['controller' => 'Projects', 'action' => 'index']);
    }

    protected function projectManageDeniedResponse(EntityInterface|array|Project $project, ?string $message = null): ?Response
    {
        if ($this->canManageProject($project)) {
            return null;
        }

        $this->Flash->error($message ?? __('You do not have permission to manage this project.'));

        return $this->redirect(['controller' => 'Projects', 'action' => 'index']);
    }

    protected function accessibleProjectsQuery(SelectQuery $query): SelectQuery
    {
        $access = $this->projectAccessScopes();
        $query->where(['Projects.deleted_at IS' => null]);
        if (!$access['all']) {
            $teamTable = $this->fetchTable('Teams');
            $serviceTable = $this->fetchTable('Services');
            $conditions = ['OR' => []];

            if ($access['departments'] !== []) {
                $servicesInDepartment = $serviceTable->find()
                    ->select(['id'])
                    ->where(['department_id IN' => $access['departments']]);

                $teamsInDepartment = $teamTable->find()
                    ->select(['id'])
                    ->where([
                        'OR' => [
                            ['department_id IN' => $access['departments']],
                            ['service_id IN' => $servicesInDepartment],
                        ],
                    ]);
                $conditions['OR'][] = ['Projects.department_id IN' => $access['departments']];
                $conditions['OR'][] = ['Projects.service_id IN' => $servicesInDepartment];
                $conditions['OR'][] = ['Projects.team_id IN' => $teamsInDepartment];
            }

            if ($access['services'] !== []) {
                $teamsInService = $teamTable->find()
                    ->select(['id'])
                    ->where(['service_id IN' => $access['services']]);
                $conditions['OR'][] = ['Projects.service_id IN' => $access['services']];
                $conditions['OR'][] = ['Projects.team_id IN' => $teamsInService];
            }

            $query = $conditions['OR'] === []
                ? $query->where(['Projects.id IS' => null])
                : $query->where($conditions);
        }

        if (!$this->canAdminister()) {
            $publishedProjectIds = $this->fetchTable('ProjectVersions')->find()
                ->select(['project_id'])
                ->where(['status' => 'published']);
            $query->where([
                'OR' => [
                    ['Projects.id IN' => $publishedProjectIds],
                    $this->projectResponsibilityConditions(),
                ],
            ]);
        }

        return $query;
    }

    private function projectIsDeleted(EntityInterface|array|Project $project): bool
    {
        $data = $project instanceof EntityInterface ? $project->toArray() : $project;

        return !empty($data['deleted_at']);
    }

    private function projectHasPublishedVersion(EntityInterface|array|Project $project): bool
    {
        $data = $project instanceof EntityInterface ? $project->toArray() : $project;

        return !empty($data['id']) && $this->fetchTable('ProjectVersions')->exists([
            'project_id' => (int)$data['id'],
            'status' => 'published',
        ]);
    }

    private function isProjectResponsible(EntityInterface|array|Project $project): bool
    {
        $userId = $this->currentUserId();
        if ($userId === null) {
            return false;
        }

        $data = $project instanceof EntityInterface ? $project->toArray() : $project;
        return match ($data['organization_level'] ?? null) {
            'department' => !empty($data['department_id']) && $this->fetchTable('Departments')->exists([
                'id' => (int)$data['department_id'], 'responsible_user_id' => $userId,
            ]),
            'service' => !empty($data['service_id']) && $this->fetchTable('Services')->exists([
                'id' => (int)$data['service_id'], 'responsible_user_id' => $userId,
            ]),
            'team' => $this->teamIsManagedByUser((int)($data['team_id'] ?? 0), $userId),
            default => false,
        };
    }

    /** @return array<string, mixed> */
    private function projectResponsibilityConditions(): array
    {
        $userId = $this->currentUserId() ?? 0;
        $services = $this->fetchTable('Services')->find()->select(['id'])->where(['responsible_user_id' => $userId]);
        $teams = $this->fetchTable('Teams')->find()->select(['id'])->where([
            'OR' => [
                ['service_id IN' => $services],
                ['service_id IS' => null, 'department_id IN' => $this->fetchTable('Departments')->find()->select(['id'])->where(['responsible_user_id' => $userId])],
            ],
        ]);

        return [
            'OR' => [
                ['Projects.organization_level' => 'department', 'Projects.department_id IN' => $this->fetchTable('Departments')->find()->select(['id'])->where(['responsible_user_id' => $userId])],
                ['Projects.organization_level' => 'service', 'Projects.service_id IN' => $services],
                ['Projects.organization_level' => 'team', 'Projects.team_id IN' => $teams],
            ],
        ];
    }

    private function teamIsManagedByUser(int $teamId, int $userId): bool
    {
        if ($teamId <= 0) {
            return false;
        }
        $team = $this->fetchTable('Teams')->find()->select(['department_id', 'service_id'])->where(['id' => $teamId])->first();
        if ($team === null) {
            return false;
        }
        if ($team->service_id !== null) {
            return $this->fetchTable('Services')->exists(['id' => $team->service_id, 'responsible_user_id' => $userId]);
        }

        return $team->department_id !== null && $this->fetchTable('Departments')->exists(['id' => $team->department_id, 'responsible_user_id' => $userId]);
    }

    /**
     * Returns the organizational scopes that may be used by the consolidated
     * project tabs. A manager can be responsible for several departments and
     * services; their permissions are combined, never replaced by one scope.
     *
     * @return array{all: bool, departments: array<int, int>, services: array<int, int>}
     */
    protected function projectAccessScopes(): array
    {
        if ($this->projectAccessScopesCache !== null) {
            return $this->projectAccessScopesCache;
        }

        $permission = $this->currentPermission();
        $userId = $this->currentUserId();
        if ($permission === null || $userId === null) {
            return $this->projectAccessScopesCache = ['all' => false, 'departments' => [], 'services' => []];
        }
        if ($permission->role === 'admin' || $permission->manager_visibility === 'global' || $permission->scope_level === 'society') {
            return $this->projectAccessScopesCache = ['all' => true, 'departments' => [], 'services' => []];
        }

        $departments = [];
        $services = [];
        if ($permission->role === 'manager') {
            foreach ($this->fetchTable('Departments')->find()->select(['id'])->where(['responsible_user_id' => $userId])->all() as $department) {
                $departments[(int)$department->id] = (int)$department->id;
            }
            foreach ($this->fetchTable('Services')->find()->select(['id'])->where(['responsible_user_id' => $userId])->all() as $service) {
                $services[(int)$service->id] = (int)$service->id;
            }
        }

        // Keep the explicit permission scope as a backwards-compatible access grant.
        if ($permission->scope_level === 'department' && $permission->department_id !== null) {
            $departments[(int)$permission->department_id] = (int)$permission->department_id;
        }
        if ($permission->scope_level === 'service' && $permission->service_id !== null) {
            $services[(int)$permission->service_id] = (int)$permission->service_id;
        }

        return $this->projectAccessScopesCache = [
            'all' => false,
            'departments' => array_values($departments),
            'services' => array_values($services),
        ];
    }

    /**
     * @return array{service: bool, department: bool, society: bool}
     */
    protected function projectOverviewAccess(): array
    {
        $access = $this->projectAccessScopes();
        if ($access['all']) {
            return ['service' => true, 'department' => true, 'society' => true];
        }

        return [
            'service' => $access['services'] !== [] || $access['departments'] !== [],
            'department' => $access['departments'] !== [],
            'society' => false,
        ];
    }

    private function canAccessProject(EntityInterface|array|Project $project, bool $manage): bool
    {
        $permission = $this->currentPermission();
        $access = $this->projectAccessScopes();
        if ($permission === null) {
            return false;
        }
        if ($access['all']) {
            return true;
        }
        if ($manage && $permission->role !== 'manager') {
            return false;
        }

        $projectPath = $this->projectScopePath($project);
        if ($projectPath === []) {
            return false;
        }

        foreach ($this->projectAccessScopePaths($access) as $scopePath) {
            if ($this->pathStartsWith($projectPath, $scopePath)) {
                return true;
            }

            if (!$manage && $permission->manager_visibility === 'include_parent' && $this->pathStartsWith($scopePath, $projectPath)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array{all: bool, departments: array<int, int>, services: array<int, int>} $access
     * @return array<int, array<int, array{level: string, id: int|null}>>
     */
    private function projectAccessScopePaths(array $access): array
    {
        $paths = [];
        foreach ($access['departments'] as $departmentId) {
            $paths[] = [
                ['level' => 'society', 'id' => null],
                ['level' => 'department', 'id' => $departmentId],
            ];
        }
        if ($access['services'] !== []) {
            foreach ($this->fetchTable('Services')->find()->select(['id', 'department_id'])->where(['id IN' => $access['services']])->all() as $service) {
                $paths[] = [
                    ['level' => 'society', 'id' => null],
                    ['level' => 'department', 'id' => (int)$service->department_id],
                    ['level' => 'service', 'id' => (int)$service->id],
                ];
            }
        }

        return $paths;
    }

    private function projectScopePath(EntityInterface|array|Project $project): array
    {
        $data = $project instanceof EntityInterface ? $project->toArray() : $project;
        $level = $data['organization_level'] ?? null;

        if ($level === 'society') {
            return [['level' => 'society', 'id' => null]];
        }

        if ($level === 'department' && !empty($data['department_id'])) {
            return [
                ['level' => 'society', 'id' => null],
                ['level' => 'department', 'id' => (int)$data['department_id']],
            ];
        }

        if ($level === 'service' && !empty($data['service_id'])) {
            $service = $data['service'] ?? $this->fetchTable('Services')->get((int)$data['service_id']);
            $departmentId = $data['department_id'] ?? ($service instanceof EntityInterface
                ? $service->get('department_id')
                : ($service['department_id'] ?? null));
            if (empty($departmentId)) {
                return [];
            }

            return [
                ['level' => 'society', 'id' => null],
                ['level' => 'department', 'id' => (int)$departmentId],
                ['level' => 'service', 'id' => (int)$data['service_id']],
            ];
        }

        if ($level === 'team' && !empty($data['team_id'])) {
            $team = $data['team'] ?? $this->fetchTable('Teams')->get(
                (int)$data['team_id'],
                contain: ['Departments', 'Services' => ['Departments']]
            );
            $teamData = $team instanceof EntityInterface ? $team->toArray() : $team;
            $teamService = $teamData['service'] ?? null;
            $teamServiceId = $teamData['service_id'] ?? null;

            if ($teamServiceId !== null && $teamService !== null) {
                $serviceDepartmentId = $teamService instanceof EntityInterface
                    ? $teamService->get('department_id')
                    : ($teamService['department_id'] ?? null);
                $departmentId = $serviceDepartmentId !== null ? (int)$serviceDepartmentId : null;
                if ($departmentId !== null) {
                    return [
                        ['level' => 'society', 'id' => null],
                        ['level' => 'department', 'id' => $departmentId],
                        ['level' => 'service', 'id' => (int)$teamServiceId],
                        ['level' => 'team', 'id' => (int)$teamData['id']],
                    ];
                }
            }

            if (($teamData['department_id'] ?? null) !== null) {
                return [
                    ['level' => 'society', 'id' => null],
                    ['level' => 'department', 'id' => (int)$teamData['department_id']],
                    ['level' => 'team', 'id' => (int)$teamData['id']],
                ];
            }
        }

        return [];
    }

    private function teamScopePath(EntityInterface|array $team): array
    {
        $data = $team instanceof EntityInterface ? $team->toArray() : $team;

        if (!empty($data['service_id'])) {
            $service = $data['service'] ?? $this->fetchTable('Services')->get(
                (int)$data['service_id'],
                contain: ['Departments']
            );
            $departmentId = $service->department_id !== null ? (int)$service->department_id : null;
            if ($departmentId !== null) {
                $path = [
                    ['level' => 'society', 'id' => null],
                    ['level' => 'department', 'id' => $departmentId],
                    ['level' => 'service', 'id' => (int)$data['service_id']],
                ];
                if (!empty($data['id'])) {
                    $path[] = ['level' => 'team', 'id' => (int)$data['id']];
                }

                return $path;
            }
        }

        if (!empty($data['department_id'])) {
            $path = [
                ['level' => 'society', 'id' => null],
                ['level' => 'department', 'id' => (int)$data['department_id']],
            ];
            if (!empty($data['id'])) {
                $path[] = ['level' => 'team', 'id' => (int)$data['id']];
            }

            return $path;
        }

        return [];
    }

    private function userManagesTeamScope(int $userId, EntityInterface|array $team): bool
    {
        $data = $team instanceof EntityInterface ? $team->toArray() : $team;

        if (!empty($data['service_id'])) {
            $service = $data['service'] ?? $this->fetchTable('Services')->get(
                (int)$data['service_id'],
                contain: ['Departments']
            );

            $department = $service instanceof EntityInterface
                ? $service->get('department')
                : ($service['department'] ?? null);
            if ($department === null) {
                return false;
            }

            $responsibleUserId = $department instanceof EntityInterface
                ? $department->get('responsible_user_id')
                : ($department['responsible_user_id'] ?? null);

            return $responsibleUserId !== null && (int)$responsibleUserId === $userId;
        }

        if (!empty($data['department_id'])) {
            return $this->fetchTable('Departments')->exists([
                'id' => (int)$data['department_id'],
                'responsible_user_id' => $userId,
            ]);
        }

        return false;
    }

    private function permissionScopePath(UserPermission $permission): array
    {
        if ($permission->scope_level === 'society') {
            return [['level' => 'society', 'id' => null]];
        }

        if ($permission->scope_level === 'department' && $permission->department_id !== null) {
            return [
                ['level' => 'society', 'id' => null],
                ['level' => 'department', 'id' => (int)$permission->department_id],
            ];
        }

        if ($permission->scope_level === 'service' && $permission->service_id !== null && $permission->service !== null && $permission->service->department_id !== null) {
            return [
                ['level' => 'society', 'id' => null],
                ['level' => 'department', 'id' => (int)$permission->service->department_id],
                ['level' => 'service', 'id' => (int)$permission->service_id],
            ];
        }

        return [];
    }

    private function pathStartsWith(array $targetPath, array $prefixPath): bool
    {
        if (count($prefixPath) > count($targetPath)) {
            return false;
        }

        foreach ($prefixPath as $index => $segment) {
            if (($targetPath[$index]['level'] ?? null) !== $segment['level']) {
                return false;
            }

            if (($segment['id'] ?? null) !== null && ($targetPath[$index]['id'] ?? null) !== $segment['id']) {
                return false;
            }
        }

        return true;
    }
}
