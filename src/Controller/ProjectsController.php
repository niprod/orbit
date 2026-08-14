<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Response;
use Cake\I18n\FrozenTime;
use Cake\ORM\Query\SelectQuery;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

/**
 * Projects Controller
 *
 * @property \App\Model\Table\ProjectsTable $Projects
 */
class ProjectsController extends AppController
{
    public function index(): ?Response
    {
        $scope = (string)$this->request->getQuery('scope', '');
        $scope = in_array($scope, ['service', 'department', 'society'], true) ? $scope : '';
        $overviewAccess = $this->projectOverviewAccess();
        if ($scope !== '' && !$overviewAccess[$scope]) {
            $this->Flash->error(__('Vous n’avez pas accès à cette vue consolidée.'));

            return $this->redirect(['action' => 'index']);
        }
        $filters = $this->rememberedFilters(
            'projects.' . ($scope !== '' ? $scope : 'index'),
            ['q', 'status', 'organization_level', 'planning_status', 'department_id', 'service_id', 'team_id'],
        );
        $departmentId = $filters['department_id'] ?? '';
        $serviceId = $filters['service_id'] ?? '';
        $teamId = $filters['team_id'] ?? '';
        $search = $filters['q'] ?? '';
        $status = $filters['status'] ?? '';
        $organizationLevel = $filters['organization_level'] ?? '';
        $planningStatus = $filters['planning_status'] ?? '';

        $visibleProjects = $this->accessibleProjectsQuery($this->Projects->find());
        $this->applyOverviewScope($visibleProjects, $scope);
        if ($departmentId !== null && $departmentId !== '') {
            $visibleProjects->where(['Projects.department_id' => $departmentId]);
        }
        if ($serviceId !== null && $serviceId !== '') {
            $visibleProjects->where(['Projects.service_id' => $serviceId]);
        }
        if ($teamId !== null && $teamId !== '') {
            $visibleProjects->where(['Projects.team_id' => $teamId]);
        }
        if ($search !== '') {
            $visibleProjects->where([
                'OR' => [
                    'Projects.name LIKE' => '%' . $search . '%',
                    'Projects.code LIKE' => '%' . $search . '%',
                ],
            ]);
        }
        $publishedProjectIds = $this->Projects->ProjectVersions->find()
            ->select(['project_id'])
            ->where(['status' => 'published']);
        $draftProjectIds = $this->Projects->ProjectVersions->find()
            ->select(['project_id'])
            ->where(['status' => 'draft']);
        if ($status === 'draft_only') {
            $visibleProjects->where(['Projects.status' => 'active', 'Projects.id NOT IN' => $publishedProjectIds]);
        } elseif ($status === 'published') {
            $visibleProjects->where(['Projects.status' => 'active', 'Projects.id IN' => $publishedProjectIds, 'Projects.id NOT IN' => $draftProjectIds]);
        } elseif ($status === 'published_with_draft') {
            $visibleProjects->where(['Projects.status' => 'active', 'Projects.id IN' => $publishedProjectIds, 'Projects.id IN' => $draftProjectIds]);
        } elseif (in_array($status, ['archived', 'cancelled'], true)) {
            $visibleProjects->where(['Projects.status' => $status]);
        }
        if (in_array($organizationLevel, ['team', 'service', 'department', 'society'], true)) {
            $visibleProjects->where(['Projects.organization_level' => $organizationLevel]);
        }
        if (in_array($planningStatus, ['draft', 'published', 'archived'], true)) {
            $projectIdsWithPlanningStatus = $this->Projects->ProjectVersions->find()
                ->select(['project_id'])
                ->where(['status' => $planningStatus]);
            $visibleProjects->where(['Projects.id IN' => $projectIdsWithPlanningStatus]);
        } elseif ($planningStatus === 'none') {
            $projectIdsWithVersions = $this->Projects->ProjectVersions->find()->select(['project_id']);
            $visibleProjects->where(['Projects.id NOT IN' => $projectIdsWithVersions]);
        }

        if ($scope !== '') {
            $visibleProjects->where(['Projects.id IN' => $this->Projects->ProjectVersions->find()
                ->select(['project_id'])
                ->where(['status' => 'published'])]);
        }

        $projects = (clone $visibleProjects)
            ->contain([
                'Departments',
                'Services',
                'Teams',
                'ProjectVersions' => function (SelectQuery $versionQuery) use ($scope): SelectQuery {
                    $versionQuery = $versionQuery
                        ->contain(['Activities' => function (SelectQuery $activityQuery): SelectQuery {
                            return $activityQuery->contain(['ActivityRoleLoads']);
                        }]);
                    if ($scope !== '') {
                        return $versionQuery->where(['ProjectVersions.status' => 'published'])
                            ->orderBy(['ProjectVersions.published_at' => 'DESC', 'ProjectVersions.id' => 'DESC']);
                    }

                    return $versionQuery->orderBy(['ProjectVersions.created_at' => 'DESC', 'ProjectVersions.id' => 'DESC']);
                },
            ])
            ->orderBy(['Projects.name' => 'ASC', 'Projects.id' => 'ASC'])
            ->all()
            ->toList();
        [$projects, $projectDepths] = $this->orderProjectsAsVisibleTree($projects);
        $projects = array_merge(
            array_filter($projects, static fn($project): bool => !in_array($project->status, ['archived', 'cancelled'], true)),
            array_filter($projects, static fn($project): bool => in_array($project->status, ['archived', 'cancelled'], true)),
        );
        $months = $scope === '' ? [] : $this->buildOverviewMonths();
        $monthGroups = [];
        foreach ($months as $month) {
            $monthGroups[$month['year']]['months'][] = $month;
        }
        $overviewProjectRows = $scope === '' ? [] : $this->buildOverviewProjectRows($projects, $projectDepths, $months);
        $manageableProjectIds = [];
        $projectDisplayStatuses = [];
        foreach ($projects as $project) {
            if ($this->canManageProject($project)) {
                $manageableProjectIds[(int)$project->id] = true;
            }
            $projectDisplayStatuses[(int)$project->id] = $this->projectDisplayStatus($project);
        }
        $access = $this->projectAccessScopes();
        $departments = $this->accessibleDepartmentOptions($access);
        $services = $this->accessibleServiceOptions($access);
        $teams = $this->accessibleTeamOptions($access);

        $this->set(compact(
            'projects',
            'scope',
            'overviewAccess',
            'manageableProjectIds',
            'projectDisplayStatuses',
            'projectDepths',
            'months',
            'monthGroups',
            'overviewProjectRows',
            'departments',
            'services',
            'teams',
            'filters',
        ));

        return null;
    }

    private function projectDisplayStatus(object $project): string
    {
        if ($project->status === 'archived') {
            return 'archived';
        }
        if ($project->status === 'cancelled') {
            return 'cancelled';
        }

        $hasPublishedVersion = false;
        $hasDraftVersion = false;
        foreach ($project->project_versions ?? [] as $version) {
            $hasPublishedVersion = $hasPublishedVersion || $version->status === 'published';
            $hasDraftVersion = $hasDraftVersion || $version->status === 'draft';
        }
        if (!$hasPublishedVersion) {
            return 'draft_only';
        }

        return $hasDraftVersion ? 'published_with_draft' : 'published';
    }

    /** @return array<int, array{key: string, shortLabel: string, year: string}> */
    private function buildOverviewMonths(): array
    {
        $labels = [1 => 'janv', 2 => 'févr', 3 => 'mars', 4 => 'avr', 5 => 'mai', 6 => 'juin', 7 => 'juil', 8 => 'août', 9 => 'sept', 10 => 'oct', 11 => 'nov', 12 => 'déc'];
        $current = new DateTimeImmutable('first day of this month');
        $start = $current->modify('-1 year')->modify('first day of January');
        $end = $current->modify('+2 years')->modify('last day of December');
        $months = [];
        for ($cursor = $start; $cursor <= $end; $cursor = $cursor->modify('+1 month')) {
            $months[] = ['key' => $cursor->format('Y-m'), 'shortLabel' => $labels[(int)$cursor->format('n')] ?? $cursor->format('m'), 'year' => $cursor->format('Y')];
        }

        return $months;
    }

    /**
     * @param array<int, \App\Model\Entity\Project> $projects
     * @param array<int, int> $projectDepths
     * @param array<int, array{key: string}> $months
     * @return array<int, array{project: \App\Model\Entity\Project, depth: int, month_totals: array<string, float>, total: float}>
     */
    private function buildOverviewProjectRows(array $projects, array $projectDepths, array $months): array
    {
        $rows = [];
        foreach ($projects as $project) {
            $totals = array_fill_keys(array_column($months, 'key'), 0.0);
            $version = $project->project_versions[0] ?? null;
            foreach ($project->status === 'cancelled' ? [] : ($version?->activities ?? []) as $activity) {
                foreach ($activity->activity_role_loads ?? [] as $load) {
                    if (array_key_exists($load->month_key, $totals)) {
                        $totals[$load->month_key] += (float)$load->load_value;
                    }
                }
            }
            foreach ($totals as $month => $total) {
                $totals[$month] = round($total, 2);
            }
            $rows[] = ['project' => $project, 'depth' => $projectDepths[(int)$project->id] ?? 0, 'month_totals' => $totals, 'total' => round(array_sum($totals), 2)];
        }

        return $rows;
    }

    private function applyOverviewScope(SelectQuery $query, string $scope): void
    {
        $access = $this->projectAccessScopes();
        if ($scope === 'society' || $access['all']) {
            return;
        }

        $teams = $this->Projects->Teams->find()->select(['id']);
        if ($scope === 'service') {
            $serviceIds = $access['services'];
            if ($access['departments'] !== []) {
                $servicesInDepartments = $this->Projects->Services->find()
                    ->select(['id'])
                    ->where(['department_id IN' => $access['departments']]);
                $serviceIds = array_values(array_unique(array_merge($serviceIds, $servicesInDepartments->all()->extract('id')->toList())));
            }
            $teams->where(['service_id IN' => $serviceIds]);
            $query->where(['OR' => [['Projects.service_id IN' => $serviceIds], ['Projects.team_id IN' => $teams]]]);

            return;
        }
        if ($scope === 'department') {
            $services = $this->Projects->Services->find()
                ->select(['id'])
                ->where(['department_id IN' => $access['departments']]);
            $teams->where(['OR' => [['department_id IN' => $access['departments']], ['service_id IN' => $services]]]);
            $query->where(['OR' => [
                ['Projects.department_id IN' => $access['departments']],
                ['Projects.service_id IN' => $services],
                ['Projects.team_id IN' => $teams],
            ]]);
        }
    }

    /**
     * @param array<int, \App\Model\Entity\Project> $projects
     * @return array{0: array<int, \App\Model\Entity\Project>, 1: array<int, int>}
     */
    private function orderProjectsAsVisibleTree(array $projects): array
    {
        $byId = [];
        $children = [];
        foreach ($projects as $project) {
            $byId[(int)$project->id] = $project;
        }
        foreach ($projects as $project) {
            $parentId = (int)($project->parent_project_id ?? 0);
            if ($parentId > 0 && isset($byId[$parentId])) {
                $children[$parentId][] = $project;
            }
        }

        $ordered = [];
        $depths = [];
        $visited = [];
        $append = function ($project, int $depth) use (&$append, &$ordered, &$depths, &$visited, $children): void {
            $id = (int)$project->id;
            if (isset($visited[$id])) {
                return;
            }
            $visited[$id] = true;
            $ordered[] = $project;
            $depths[$id] = $depth;
            foreach ($children[$id] ?? [] as $child) {
                $append($child, $depth + 1);
            }
        };
        foreach ($projects as $project) {
            $parentId = (int)($project->parent_project_id ?? 0);
            if ($parentId === 0 || !isset($byId[$parentId])) {
                $append($project, 0);
            }
        }
        foreach ($projects as $project) {
            $append($project, 0);
        }

        return [$ordered, $depths];
    }

    /** @param array{all: bool, departments: array<int, int>, services: array<int, int>} $access */
    private function accessibleDepartmentOptions(array $access): array
    {
        $query = $this->Projects->Departments->find('list')->orderBy(['Departments.name' => 'ASC']);
        if (!$access['all']) {
            $query->where($access['departments'] === []
                ? ['Departments.id IS' => null]
                : ['Departments.id IN' => $access['departments']]);
        }

        return $query->toArray();
    }

    /** @param array{all: bool, departments: array<int, int>, services: array<int, int>} $access */
    private function accessibleServiceOptions(array $access): array
    {
        $query = $this->Projects->Services->find('list')->orderBy(['Services.name' => 'ASC']);
        if (!$access['all']) {
            $conditions = [];
            if ($access['services'] !== []) {
                $conditions[] = ['Services.id IN' => $access['services']];
            }
            if ($access['departments'] !== []) {
                $conditions[] = ['Services.department_id IN' => $access['departments']];
            }
            $query->where($conditions === [] ? ['Services.id IS' => null] : ['OR' => $conditions]);
        }

        return $query->toArray();
    }

    /** @param array{all: bool, departments: array<int, int>, services: array<int, int>} $access */
    private function accessibleTeamOptions(array $access): array
    {
        $query = $this->Projects->Teams->find('list')->orderBy(['Teams.name' => 'ASC']);
        if (!$access['all']) {
            $conditions = [];
            if ($access['departments'] !== []) {
                $services = $this->Projects->Services->find()
                    ->select(['id'])
                    ->where(['department_id IN' => $access['departments']]);
                $conditions[] = ['Teams.department_id IN' => $access['departments']];
                $conditions[] = ['Teams.service_id IN' => $services];
            }
            if ($access['services'] !== []) {
                $conditions[] = ['Teams.service_id IN' => $access['services']];
            }
            $query->where($conditions === [] ? ['Teams.id IS' => null] : ['OR' => $conditions]);
        }

        return $query->toArray();
    }

    public function view($id = null): ?Response
    {
        $project = $this->Projects->get($id);

        if ($response = $this->projectAccessDeniedResponse($project)) {
            return $response;
        }

        return $this->projectWorkspaceRedirect((int)$project->id);
    }

    public function add(): ?Response
    {
        $project = $this->Projects->newEmptyEntity();
        if ($this->request->is('post')) {
            $project = $this->Projects->patchEntity($project, $this->normalizeProjectFormData($this->request->getData()));
            if (!$this->canManageProject($project)) {
                $this->Flash->error(__('You do not have permission to manage this project.'));

                return $this->redirect(['action' => 'index']);
            }
            if (!$project->hasErrors()) {
                $connection = $this->Projects->getConnection();
                $projectVersionId = null;
                try {
                    $connection->transactional(function () use ($project, &$projectVersionId): void {
                        $savedProject = $this->Projects->saveOrFail($project);
                        $version = $this->Projects->ProjectVersions->newEntity([
                            'project_id' => $savedProject->id,
                            'name' => __('Planning initial'),
                            'status' => 'draft',
                            'published_at' => null,
                        ]);
                        $version = $this->Projects->ProjectVersions->saveOrFail($version);
                        $projectVersionId = (int)$version->id;
                    });
                } catch (Throwable $exception) {
                    $this->Flash->error($exception->getMessage());
                }

                if ($projectVersionId !== null) {
                    $this->Flash->success(__('Le projet et son planning initial ont été créés.'));

                    return $this->redirect(['controller' => 'ProjectVersions', 'action' => 'view', $projectVersionId]);
                }
            }
            $this->Flash->error(__('The project could not be saved. Please, try again.'));
        }
        $parentProjects = $this->Projects->ParentProjects->find('list', limit: 200)
            ->orderBy(['ParentProjects.name' => 'ASC'])
            ->all();
        $departments = $this->Projects->Departments->find('list', limit: 200)->all();
        $services = $this->Projects->Services->find('list', limit: 200)->all();
        $teams = $this->Projects->Teams->find('list', limit: 200)->all();
        $this->set(compact('project', 'parentProjects', 'departments', 'services', 'teams'));

        return null;
    }

    public function edit($id = null): ?Response
    {
        $project = $this->Projects->get($id, contain: []);
        $returnVersionId = (int)($this->request->getData('return_version_id') ?? 0);
        if (!$this->canManageProject($project)) {
            $this->Flash->error(__('You do not have permission to manage this project.'));

            return $this->redirect(['action' => 'index']);
        }

        if ($this->request->is(['patch', 'post', 'put'])) {
            $data = $this->request->getData();
            $data['status'] = $project->status;
            $project = $this->Projects->patchEntity(
                $project,
                $this->normalizeProjectFormData($data, $project->organization_level)
            );
            if (!$this->canManageProject($project)) {
                $this->Flash->error(__('You do not have permission to manage this project.'));

                return $this->redirect(['action' => 'index']);
            }
            if ($this->Projects->save($project)) {
                $this->Flash->success(__('The project has been saved.'));

                if ($returnVersionId > 0) {
                    return $this->redirect(['controller' => 'ProjectVersions', 'action' => 'view', $returnVersionId]);
                }

                return $this->redirect(['action' => 'view', $project->id]);
            }
            $this->Flash->error(__('The project could not be saved. Please, try again.'));
        }
        $parentProjects = $this->Projects->ParentProjects->find('list', limit: 200)
            ->where(['ParentProjects.id !=' => $project->id])
            ->orderBy(['ParentProjects.name' => 'ASC'])
            ->all();
        $scopeOptions = $this->projectScopeOptions($project->organization_level);
        $departments = $scopeOptions['departments'];
        $services = $scopeOptions['services'];
        $teams = $scopeOptions['teams'];
        $this->set(compact('project', 'parentProjects', 'departments', 'services', 'teams'));

        return null;
    }

    /**
     * Change the organizational level and its matching scope after an explicit impact review.
     */
    public function changeScope($id = null): ?Response
    {
        $project = $this->Projects->get($id);
        if (!$this->canManageProject($project)) {
            $this->Flash->error(__('Vous n’avez pas le droit de modifier ce projet.'));

            return $this->redirect(['action' => 'index']);
        }

        $diagnosis = null;
        if ($this->request->is(['post', 'put', 'patch'])) {
            $submittedData = $this->request->getData();
            foreach (['name', 'code', 'description', 'status', 'has_level_skip'] as $field) {
                if (!array_key_exists($field, $submittedData)) {
                    $submittedData[$field] = $project->get($field);
                }
            }
            $submittedData['status'] = $project->status;
            $data = $this->normalizeProjectFormData($submittedData, $project->organization_level);
            $proposedProject = $this->Projects->patchEntity(clone $project, $data);
            $diagnosis = $this->scopeChangeDiagnosis($project, $proposedProject);

            if ($this->request->getData('confirm_scope_change') === '1') {
                if (empty($this->request->getData('scope_change_confirmed'))) {
                    $this->Flash->error(__('Confirmez la prise en compte des conséquences avant de changer de périmètre.'));
                } elseif ($diagnosis['blockers'] !== []) {
                    $this->Flash->error(__('Le changement de périmètre ne peut pas être appliqué tant que les points bloquants ne sont pas résolus.'));
                } elseif ($proposedProject->hasErrors()) {
                    $this->Flash->error(__('Le nouveau périmètre est invalide. Corrigez les champs signalés.'));
                } elseif (!$this->canManageProject($proposedProject)) {
                    $this->Flash->error(__('Vous n’avez pas le droit de gérer ce projet dans le périmètre demandé.'));
                } elseif ($this->Projects->save($proposedProject, ['allowOrganizationLevelChange' => true])) {
                    $this->Flash->success(__('Le périmètre du projet a été modifié. Les versions existantes ont été conservées.'));

                    return $this->redirect(['action' => 'view', $project->id]);
                } else {
                    $this->Flash->error(__('Le changement de périmètre n’a pas pu être enregistré.'));
                }
            }
            $project = $proposedProject;
        }

        $parentProjects = $this->Projects->ParentProjects->find('list', limit: 200)
            ->where(['ParentProjects.id !=' => $project->id])
            ->orderBy(['ParentProjects.name' => 'ASC'])
            ->all();
        $scopeOptions = $this->projectScopeOptions();
        $departments = $scopeOptions['departments'];
        $services = $scopeOptions['services'];
        $teams = $scopeOptions['teams'];
        $this->set(compact('project', 'parentProjects', 'departments', 'services', 'teams', 'diagnosis'));

        return null;
    }

    public function createVersion($projectId = null): Response
    {
        $this->request->allowMethod(['post']);

        $project = $this->Projects->get($projectId);
        if ($response = $this->projectManageDeniedResponse($project)) {
            return $response;
        }
        $name = trim((string)$this->request->getData('name'));
        $sourceVersionId = (int)($this->request->getData('source_version_id') ?? 0);
        $sourceVersion = null;

        if ($name === '') {
            $name = 'Draft ' . FrozenTime::now()->format('Y-m');
        }

        if ($sourceVersionId > 0) {
            $sourceVersion = $this->Projects->ProjectVersions->get($sourceVersionId, contain: [
                'Activities' => ['ActivityRoleLoads', 'ActivityMilestoneDependencies'],
                'Milestones',
            ]);
            if ((int)$sourceVersion->project_id !== (int)$project->id) {
                $this->Flash->error(__('The selected source version does not belong to this project.'));

                return $this->projectWorkspaceRedirect((int)$project->id);
            }
        }

        $connection = $this->Projects->getConnection();
        $createdVersionId = null;
        try {
            $connection->transactional(function () use ($project, $name, $sourceVersion, &$createdVersionId): void {
                $version = $this->Projects->ProjectVersions->newEntity([
                    'project_id' => $project->id,
                    'name' => $name,
                    'status' => 'draft',
                    'published_at' => null,
                ]);
                $version = $this->Projects->ProjectVersions->saveOrFail($version);
                $createdVersionId = (int)$version->id;

                if ($sourceVersion !== null) {
                    $this->copyVersionSnapshot($sourceVersion, $version);
                }
            });
            $this->Flash->success(__('The draft version has been created.'));
        } catch (RuntimeException $exception) {
            $this->Flash->error($exception->getMessage());
        }

        if ($createdVersionId !== null) {
            return $this->redirect(['controller' => 'ProjectVersions', 'action' => 'view', $createdVersionId]);
        }

        return $this->projectWorkspaceRedirect((int)$project->id);
    }

    public function publishVersion($projectId = null, $versionId = null): Response
    {
        $this->request->allowMethod(['post']);

        $project = $this->Projects->get($projectId, contain: ['ProjectVersions']);
        if ($response = $this->projectManageDeniedResponse($project)) {
            return $response;
        }
        $version = $this->Projects->ProjectVersions->get($versionId, contain: [
            'Activities' => ['ActivityRoleLoads', 'ActivityMilestoneDependencies'],
            'Milestones',
        ]);

        if ((int)$version->project_id !== (int)$project->id) {
            $this->Flash->error(__('The selected version does not belong to this project.'));

            return $this->projectWorkspaceRedirect((int)$project->id);
        }

        if ($version->status !== 'draft') {
            $this->Flash->error(__('Only a draft version can be published.'));

            return $this->redirect(['controller' => 'ProjectVersions', 'action' => 'view', $version->id]);
        }

        $comment = trim((string)$this->request->getData('comment'));

        $connection = $this->Projects->getConnection();
        try {
            $connection->transactional(function () use ($project, $version, $comment): void {
                $currentPublished = $this->Projects->ProjectVersions->find()
                    ->where(['project_id' => $project->id, 'status' => 'published'])
                    ->all();

                foreach ($currentPublished as $publishedVersion) {
                    $publishedVersion->status = 'archived';
                    $publishedVersion->published_at = null;
                    $this->Projects->ProjectVersions->saveOrFail($publishedVersion);
                }

                $version->status = 'published';
                $version->published_at = FrozenTime::now();
                $this->Projects->ProjectVersions->saveOrFail($version);

                $rootProjectId = $this->resolveRootProjectId((int)$project->id);
                $report = $this->Projects->PublicationReports->newEntity([
                    'root_project_id' => $rootProjectId,
                    'project_id' => $project->id,
                    'project_version_id' => $version->id,
                    'title' => sprintf('Publication %s - %s', $project->code, $version->name),
                    'summary' => sprintf(
                        'Version publiée le %s. Elle contient %d activité(s) et %d jalon(s).',
                        FrozenTime::now()->i18nFormat('dd/MM/yyyy HH:mm'),
                        count($version->activities ?? []),
                        count($version->milestones ?? []),
                    ),
                    'comment' => $comment !== '' ? $comment : null,
                ]);
                $report = $this->Projects->PublicationReports->saveOrFail($report);

                $items = [];
                foreach ($version->milestones ?? [] as $milestone) {
                    $items[] = $this->Projects->PublicationReports->PublicationReportItems->newEntity([
                        'publication_report_id' => $report->id,
                        'type' => 'milestone_added',
                        'severity' => $milestone->visibility === 'public' ? 'info' : 'warning',
                        'message' => sprintf('Jalon %s (%s)', $milestone->name, $milestone->visibility),
                        'related_project_id' => $project->id,
                        'related_activity_id' => $milestone->activity_id,
                        'related_milestone_stable_key' => $milestone->stable_key,
                    ]);
                }
                if ($items !== []) {
                    $this->Projects->PublicationReports->PublicationReportItems->saveManyOrFail($items);
                }
            });
            $this->Flash->success(__('La version a été publiée.'));
        } catch (RuntimeException $exception) {
            $this->Flash->error($exception->getMessage());
        }

        return $this->redirect(['controller' => 'ProjectVersions', 'action' => 'view', $version->id]);
    }

    public function startDraft($projectId = null, $sourceVersionId = null): Response
    {
        $this->request->allowMethod(['post']);
        $project = $this->Projects->get($projectId);
        if ($response = $this->projectManageDeniedResponse($project)) {
            return $response;
        }
        $sourceVersion = $this->Projects->ProjectVersions->get($sourceVersionId, contain: [
            'Activities' => ['ActivityRoleLoads', 'ActivityMilestoneDependencies'],
            'Milestones',
        ]);
        if ((int)$sourceVersion->project_id !== (int)$project->id || $sourceVersion->status === 'draft') {
            $this->Flash->error(__('La version sélectionnée ne peut pas servir de référence publiée.'));

            return $this->redirect([
                'controller' => 'ProjectVersions',
                'action' => 'view',
                $sourceVersion->id,
            ]);
        }

        $draft = $this->Projects->ProjectVersions->find()
            ->where(['project_id' => $project->id, 'status' => 'draft'])
            ->orderBy(['created_at' => 'DESC', 'id' => 'DESC'])
            ->first();
        if ($draft === null) {
            try {
                $draft = $this->Projects->getConnection()->transactional(function () use ($project, $sourceVersion) {
                    $newDraft = $this->Projects->ProjectVersions->newEntity([
                        'project_id' => $project->id,
                        'name' => __('Brouillon {0}', FrozenTime::now()->format('Y-m-d H:i')),
                        'status' => 'draft',
                        'published_at' => null,
                    ]);
                    $newDraft = $this->Projects->ProjectVersions->saveOrFail($newDraft);
                    $this->copyVersionSnapshot($sourceVersion, $newDraft);

                    return $newDraft;
                });
            } catch (Throwable) {
                $this->Flash->error(__('Impossible de préparer le brouillon. La version publiée reste inchangée.'));

                return $this->redirect([
                    'controller' => 'ProjectVersions',
                    'action' => 'view',
                    $sourceVersion->id,
                ]);
            }
            $this->Flash->success(__('Un brouillon a été créé pour vos modifications.'));
        }

        return $this->redirect([
            'controller' => 'ProjectVersions',
            'action' => 'view',
            $draft->id,
        ]);
    }

    public function deleteDraftVersion($projectId = null, $versionId = null): Response
    {
        $this->request->allowMethod(['post', 'delete']);

        $project = $this->Projects->get($projectId);
        if ($response = $this->projectManageDeniedResponse($project)) {
            return $response;
        }

        $version = $this->Projects->ProjectVersions->get($versionId);
        if ((int)$version->project_id !== (int)$project->id) {
            $this->Flash->error(__('The selected version does not belong to this project.'));

            return $this->projectWorkspaceRedirect((int)$project->id);
        }

        if ($version->status !== 'draft') {
            $this->Flash->error(__('Only a draft version can be deleted from the project cockpit.'));

            return $this->redirect(['controller' => 'ProjectVersions', 'action' => 'view', $version->id]);
        }

        $connection = $this->Projects->getConnection();
        try {
            $connection->transactional(function () use ($version): void {
                $activities = $this->Projects->ProjectVersions->Activities;
                $milestones = $this->Projects->ProjectVersions->Milestones;
                $milestoneIds = $milestones->find()
                    ->select(['id'])
                    ->where(['project_version_id' => $version->id])
                    ->all()
                    ->extract('id')
                    ->toList();

                if ($milestoneIds !== []) {
                    $milestones->updateAll(
                        ['linked_program_milestone_id' => null],
                        ['linked_program_milestone_id IN' => $milestoneIds]
                    );
                }
                $milestones->deleteAll(['project_version_id' => $version->id]);

                $activities->updateAll(
                    ['parent_activity_id' => null],
                    ['project_version_id' => $version->id]
                );
                $activities->deleteAll(['project_version_id' => $version->id]);

                $this->Projects->ProjectVersions->deleteOrFail($version);
            });
            $this->Flash->success(__('The draft version has been deleted.'));
        } catch (RuntimeException $exception) {
            $this->Flash->error($exception->getMessage());
        }

        return $this->projectWorkspaceRedirect((int)$project->id);
    }

    public function archive($projectId = null): Response
    {
        return $this->closeProject($projectId, 'archived');
    }

    public function cancel($projectId = null): Response
    {
        return $this->closeProject($projectId, 'cancelled');
    }

    private function closeProject($projectId, string $status): Response
    {
        $this->request->allowMethod(['post']);
        $project = $this->Projects->get($projectId);
        if ($response = $this->projectManageDeniedResponse($project)) {
            return $response;
        }
        if ($project->parent_project_id !== null) {
            $this->Flash->error(__('Un projet enfant ne peut pas être {0} seul.', $status === 'archived' ? __('archivé') : __('annulé')));

            return $this->redirect(['action' => 'view', $project->id]);
        }
        $projectIds = $this->descendantProjectIds((int)$project->id);
        $this->Projects->updateAll(['status' => $status], ['id IN' => $projectIds]);
        $this->Flash->success($status === 'archived'
            ? __('Le projet et ses projets enfants ont été archivés.')
            : __('Le projet et ses projets enfants ont été annulés.'));

        return $this->redirect(['action' => 'index']);
    }

    /** @return array<int, int> */
    private function descendantProjectIds(int $projectId): array
    {
        $ids = [$projectId];
        $pending = [$projectId];
        while ($pending !== []) {
            $children = $this->Projects->find()->select(['id'])->where(['parent_project_id IN' => $pending])->all()->extract('id')->toList();
            $pending = array_values(array_diff(array_map('intval', $children), $ids));
            $ids = array_merge($ids, $pending);
        }

        return $ids;
    }

    public function delete($id = null): Response
    {
        $this->request->allowMethod(['post', 'delete']);
        $project = $this->Projects->get($id);
        if ($response = $this->projectManageDeniedResponse($project)) {
            return $response;
        }

        $linkedProjectCount = $this->Projects->find()
            ->where(['parent_project_id' => $project->id])
            ->count();

        if ($project->parent_project_id !== null || $linkedProjectCount > 0) {
            $this->Flash->error(__('This project is linked to another project and cannot be deleted.'));

            return $this->redirect(['action' => 'view', $project->id]);
        }

        $project->deleted_at = FrozenTime::now();
        $project->deleted_by_user_id = $this->currentUserId();
        if ($this->Projects->save($project)) {
            $this->Flash->success(__('Le projet a été déplacé dans la corbeille.'));
        } else {
            $this->Flash->error(__('The project could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }

    public function trash(): ?Response
    {
        if ($response = $this->requireAdminAccess(__('La corbeille est réservée aux administrateurs.'))) {
            return $response;
        }

        $projects = $this->Projects->find()
            ->contain(['Departments', 'Services', 'Teams'])
            ->where(['Projects.deleted_at IS NOT' => null])
            ->orderBy(['Projects.deleted_at' => 'DESC', 'Projects.id' => 'DESC'])
            ->all();
        $this->set(compact('projects'));

        return null;
    }

    public function restore($id = null): Response
    {
        $this->request->allowMethod(['post']);
        if ($response = $this->requireAdminAccess(__('La restauration est réservée aux administrateurs.'))) {
            return $response;
        }
        $project = $this->Projects->get($id);
        if ($project->deleted_at === null) {
            $this->Flash->error(__('Ce projet n’est pas dans la corbeille.'));
        } else {
            $project->deleted_at = null;
            $project->deleted_by_user_id = null;
            $this->Projects->saveOrFail($project);
            $this->Flash->success(__('Le projet a été rétabli.'));
        }

        return $this->redirect(['action' => 'trash']);
    }

    public function purge($id = null): Response
    {
        $this->request->allowMethod(['post', 'delete']);
        if ($response = $this->requireAdminAccess(__('La suppression définitive est réservée aux administrateurs.'))) {
            return $response;
        }
        $project = $this->Projects->get($id);
        if ($project->deleted_at === null) {
            $this->Flash->error(__('Seuls les projets de la corbeille peuvent être supprimés définitivement.'));
        } elseif ($this->Projects->exists(['parent_project_id' => $project->id])) {
            $this->Flash->error(__('Ce projet est encore lié à un autre projet et ne peut pas être supprimé définitivement.'));
        } else {
            $this->Projects->deleteOrFail($project);
            $this->Flash->success(__('Le projet a été supprimé définitivement.'));
        }

        return $this->redirect(['action' => 'trash']);
    }

    private function projectWorkspaceRedirect(int $projectId): Response
    {
        $version = $this->selectProjectWorkspaceVersion($projectId);
        if ($version === null) {
            $this->Flash->warning(__('This project has no planning version yet.'));

            return $this->redirect(['action' => 'index']);
        }

        return $this->redirect(['controller' => 'ProjectVersions', 'action' => 'view', $version->id]);
    }

    private function selectProjectWorkspaceVersion(int $projectId): ?object
    {
        $versions = $this->Projects->ProjectVersions->find()
            ->where(['project_id' => $projectId])
            ->orderBy(['created_at' => 'DESC', 'id' => 'DESC'])
            ->all()
            ->toList();

        foreach (['draft', 'published', 'archived'] as $status) {
            foreach ($versions as $version) {
                if ($version->status === $status) {
                    return $version;
                }
            }
        }

        return null;
    }

    private function copyVersionSnapshot(object $sourceVersion, object $targetVersion): void
    {
        $activityMap = [];
        $remainingActivities = array_values($sourceVersion->activities ?? []);

        while ($remainingActivities !== []) {
            $progress = false;
            foreach ($remainingActivities as $index => $sourceActivity) {
                $parentId = $sourceActivity->parent_activity_id;
                if ($parentId !== null && !array_key_exists((string)$parentId, $activityMap)) {
                    continue;
                }

                $activity = $this->Projects->ProjectVersions->Activities->newEntity([
                    'project_version_id' => $targetVersion->id,
                    'project_id' => $targetVersion->project_id,
                    'parent_activity_id' => $parentId !== null ? $activityMap[(string)$parentId] : null,
                    'role_id' => $sourceActivity->role_id,
                    'name' => $sourceActivity->name,
                    'start_date' => $sourceActivity->start_date,
                    'end_date' => $sourceActivity->end_date,
                    'sort_order' => $sourceActivity->sort_order,
                ]);
                $activity = $this->Projects->ProjectVersions->Activities->saveOrFail($activity);
                $activityMap[(string)$sourceActivity->id] = $activity->id;

                foreach ($sourceActivity->activity_role_loads ?? [] as $roleLoad) {
                    $load = $this->Projects->ProjectVersions->Activities->ActivityRoleLoads->newEntity([
                        'activity_id' => $activity->id,
                        'role_id' => $roleLoad->role_id,
                        'month_key' => $roleLoad->month_key,
                        'load_value' => $roleLoad->load_value,
                    ]);
                    $this->Projects->ProjectVersions->Activities->ActivityRoleLoads->saveOrFail($load);
                }

                foreach ($sourceActivity->activity_milestone_dependencies ?? [] as $dependency) {
                    $copiedDependency = $this->Projects->ProjectVersions->Activities->ActivityMilestoneDependencies->newEntity([
                        'activity_id' => $activity->id,
                        'source_project_id' => $dependency->source_project_id,
                        'milestone_stable_key' => $dependency->milestone_stable_key,
                    ]);
                    $this->Projects->ProjectVersions->Activities->ActivityMilestoneDependencies->saveOrFail($copiedDependency);
                }

                unset($remainingActivities[$index]);
                $progress = true;
            }

            if (!$progress) {
                throw new RuntimeException('Unable to copy the selected source version.');
            }
        }

        $sourceMilestones = $sourceVersion->milestones ?? [];
        $milestoneMap = [];
        foreach ($sourceMilestones as $sourceMilestone) {
            $milestone = $this->Projects->ProjectVersions->Milestones->newEntity([
                'project_id' => $targetVersion->project_id,
                'project_version_id' => $targetVersion->id,
                'stable_key' => $sourceMilestone->stable_key,
                'name' => $sourceMilestone->name,
                'type' => $sourceMilestone->type,
                'visibility' => $sourceMilestone->visibility,
                'fixed_date' => $sourceMilestone->fixed_date,
                'activity_id' => $sourceMilestone->activity_id !== null
                    ? ($activityMap[(string)$sourceMilestone->activity_id] ?? null)
                    : null,
                'linked_program_milestone_id' => null,
            ]);
            $milestone = $this->Projects->ProjectVersions->Milestones->saveOrFail($milestone);
            $milestoneMap[(string)$sourceMilestone->id] = $milestone->id;
        }

        foreach ($sourceMilestones as $sourceMilestone) {
            if ($sourceMilestone->linked_program_milestone_id === null) {
                continue;
            }
            $targetMilestoneId = $milestoneMap[(string)$sourceMilestone->id] ?? null;
            $targetLinkedId = $milestoneMap[(string)$sourceMilestone->linked_program_milestone_id] ?? null;
            if ($targetMilestoneId === null || $targetLinkedId === null) {
                continue;
            }
            $targetMilestone = $this->Projects->ProjectVersions->Milestones->get($targetMilestoneId);
            $targetMilestone->linked_program_milestone_id = $targetLinkedId;
            $this->Projects->ProjectVersions->Milestones->saveOrFail($targetMilestone);
        }
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function normalizeProjectFormData(array $data, ?string $currentLevel = null): array
    {
        if (!array_key_exists('organization_level', $data) && $currentLevel !== null) {
            $data['organization_level'] = $currentLevel;
        }

        $level = (string)($data['organization_level'] ?? '');

        $data['name'] = trim((string)($data['name'] ?? ''));
        $data['code'] = trim((string)($data['code'] ?? ''));
        if ($data['code'] === '' && $data['name'] !== '') {
            $data['code'] = $this->nextProjectCode($data['name']);
        }
        if (!array_key_exists('status', $data) || $data['status'] === '') {
            $data['status'] = 'active';
        }

        $data['is_program'] = $level === 'society' ? '1' : '0';

        if ($level !== 'department') {
            $data['department_id'] = null;
        }
        if ($level !== 'service') {
            $data['service_id'] = null;
        }
        if ($level !== 'team') {
            $data['team_id'] = null;
        }

        $data['has_level_skip'] = !empty($data['has_level_skip']) ? '1' : '0';

        return $data;
    }

    /** @return array{departments: array<int|string, string>, services: array<int|string, string>, teams: array<int|string, string>} */
    private function projectScopeOptions(?string $level = null): array
    {
        return [
            'departments' => $level === null || $level === 'department'
                ? $this->Projects->Departments->find('list', limit: 200)->orderBy(['Departments.name' => 'ASC'])->toArray()
                : [],
            'services' => $level === null || $level === 'service'
                ? $this->Projects->Services->find('list', limit: 200)->orderBy(['Services.name' => 'ASC'])->toArray()
                : [],
            'teams' => $level === null || $level === 'team'
                ? $this->Projects->Teams->find('list', limit: 200)->orderBy(['Teams.name' => 'ASC'])->toArray()
                : [],
        ];
    }

    /**
     * @return array{warnings: array<int, string>, blockers: array<int, string>}
     */
    private function scopeChangeDiagnosis($currentProject, $proposedProject): array
    {
        $levelLabels = [
            'society' => __('Société / programme'),
            'department' => __('Département'),
            'service' => __('Service'),
            'team' => __('Équipe'),
        ];
        $ranks = ['society' => 1, 'department' => 2, 'service' => 3, 'team' => 4];
        $warnings = [];
        $blockers = [];
        $currentLevel = (string)$currentProject->organization_level;
        $proposedLevel = (string)$proposedProject->organization_level;

        if ($currentLevel !== $proposedLevel) {
            $warnings[] = __('Le niveau passe de {0} à {1}.', $levelLabels[$currentLevel] ?? $currentLevel, $levelLabels[$proposedLevel] ?? $proposedLevel);
        }
        if ((bool)$currentProject->is_program !== (bool)$proposedProject->is_program) {
            $warnings[] = (bool)$proposedProject->is_program
                ? __('Le projet deviendra un programme société.')
                : __('Le projet ne sera plus traité comme un programme société.');
        }

        $versions = $this->Projects->ProjectVersions->find()->where(['project_id' => $currentProject->id]);
        $versionCount = $versions->count();
        if ($versionCount > 0) {
            $warnings[] = __('Les {0} version(s) de planning, leurs activités, jalons et charges sont conservés. Les vues métier les afficheront dans le nouveau périmètre.', $versionCount);
        }
        $reportCount = $this->Projects->PublicationReports->find()->where(['project_id' => $currentProject->id])->count();
        if ($reportCount > 0) {
            $warnings[] = __('Les {0} rapport(s) de publication restent rattachés à ce projet et sont conservés.', $reportCount);
        }

        $parentId = $proposedProject->parent_project_id;
        if ($parentId !== null && $parentId !== '') {
            $parent = $this->Projects->find()->select(['id', 'organization_level'])->where(['id' => $parentId])->first();
            if ($parent === null) {
                $blockers[] = __('Le projet parent sélectionné n’existe plus.');
            } elseif (($ranks[(string)$parent->organization_level] ?? 99) >= ($ranks[$proposedLevel] ?? 0)) {
                $blockers[] = __('Le parent doit être situé à un niveau strictement supérieur au nouveau niveau du projet.');
            } elseif ($this->wouldCreateProjectCycle((int)$currentProject->id, (int)$parentId)) {
                $blockers[] = __('Le parent sélectionné est un descendant de ce projet et créerait un cycle hiérarchique.');
            }
        }

        $children = $this->Projects->find()
            ->select(['id', 'name', 'organization_level'])
            ->where(['parent_project_id' => $currentProject->id])
            ->all();
        foreach ($children as $child) {
            if (($ranks[(string)$child->organization_level] ?? 0) <= ($ranks[$proposedLevel] ?? 99)) {
                $blockers[] = __('Le projet enfant « {0} » ({1}) ne serait plus situé sous un parent de niveau supérieur. Modifiez d’abord son rattachement ou son périmètre.', $child->name, $levelLabels[(string)$child->organization_level] ?? $child->organization_level);
            }
        }

        return compact('warnings', 'blockers');
    }

    private function wouldCreateProjectCycle(int $projectId, int $parentProjectId): bool
    {
        $visited = [];
        while ($parentProjectId > 0 && !isset($visited[$parentProjectId])) {
            if ($parentProjectId === $projectId) {
                return true;
            }
            $visited[$parentProjectId] = true;
            $parent = $this->Projects->find()
                ->select(['id', 'parent_project_id'])
                ->where(['id' => $parentProjectId])
                ->first();
            if ($parent === null || $parent->parent_project_id === null) {
                return false;
            }
            $parentProjectId = (int)$parent->parent_project_id;
        }

        return false;
    }

    private function nextProjectCode(string $name): string
    {
        $normalized = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
        $code = strtoupper((string)$normalized);
        $code = preg_replace('/[^A-Z0-9]+/', '-', $code) ?? '';
        $code = trim($code, '-');
        $code = substr($code, 0, 90);
        $code = $code !== '' ? $code : 'PROJET';

        $candidate = $code;
        $suffix = 2;
        while ($this->Projects->exists(['code' => $candidate])) {
            $candidate = substr($code, 0, 100 - strlen((string)$suffix) - 1) . '-' . $suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function resolveRootProjectId(int $projectId): int
    {
        $currentProjectId = $projectId;

        while (true) {
            $project = $this->Projects->get($currentProjectId);
            if ($project->parent_project_id === null) {
                return (int)$project->id;
            }
            $currentProjectId = (int)$project->parent_project_id;
        }
    }
}
