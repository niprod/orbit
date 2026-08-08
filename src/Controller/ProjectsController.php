<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Response;
use Cake\I18n\FrozenTime;
use Cake\ORM\Query\SelectQuery;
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
        $isSocietyScope = $scope === 'society';
        $filters = $this->rememberedFilters(
            'projects.' . ($isSocietyScope ? 'society' : 'index'),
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
        if ($isSocietyScope) {
            $visibleProjects->where(['Projects.organization_level' => 'society']);
        }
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
        if (in_array($status, ['draft', 'active', 'archived'], true)) {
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

        $query = (clone $visibleProjects)
            ->contain([
                'ParentProjects',
                'Departments',
                'Services',
                'Teams',
                'ProjectVersions' => function (SelectQuery $versionQuery): SelectQuery {
                    return $versionQuery->orderBy(['ProjectVersions.created_at' => 'DESC', 'ProjectVersions.id' => 'DESC']);
                },
            ])
            ->orderBy(['Projects.updated_at' => 'DESC', 'Projects.id' => 'DESC']);

        $projects = $this->paginate($query);
        $manageableProjectIds = [];
        foreach ($projects as $project) {
            if ($this->canManageProject($project)) {
                $manageableProjectIds[(int)$project->id] = true;
            }
        }
        $stats = [
            'projects' => (clone $visibleProjects)->count(),
            'programs' => (clone $visibleProjects)->where(['Projects.is_program' => true])->count(),
            'draft' => (clone $visibleProjects)->where(['Projects.status' => 'draft'])->count(),
            'active' => (clone $visibleProjects)->where(['Projects.status' => 'active'])->count(),
            'archived' => (clone $visibleProjects)->where(['Projects.status' => 'archived'])->count(),
        ];
        $departments = $this->Projects->Departments->find('list', limit: 200)
            ->orderBy(['Departments.name' => 'ASC'])
            ->all();
        $services = $this->Projects->Services->find('list', limit: 200)
            ->orderBy(['Services.name' => 'ASC'])
            ->all();
        $teams = $this->Projects->Teams->find('list', limit: 200)
            ->orderBy(['Teams.name' => 'ASC'])
            ->all();

        $this->set(compact(
            'projects',
            'stats',
            'isSocietyScope',
            'manageableProjectIds',
            'departments',
            'services',
            'teams',
            'filters',
        ));

        return null;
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
            $project = $this->Projects->patchEntity(
                $project,
                $this->normalizeProjectFormData($this->request->getData(), $project->organization_level)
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
        $departments = $this->Projects->Departments->find('list', limit: 200)->all();
        $services = $this->Projects->Services->find('list', limit: 200)->all();
        $teams = $this->Projects->Teams->find('list', limit: 200)->all();
        $this->set(compact('project', 'parentProjects', 'departments', 'services', 'teams'));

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
            $this->Flash->success(__('The version has been published.'));
        } catch (RuntimeException $exception) {
            $this->Flash->error($exception->getMessage());
        }

        return $this->redirect(['controller' => 'ProjectVersions', 'action' => 'view', $version->id]);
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
        $this->request->allowMethod(['post']);

        $project = $this->Projects->get($projectId, contain: ['ProjectVersions']);
        if ($response = $this->projectManageDeniedResponse($project)) {
            return $response;
        }
        $connection = $this->Projects->getConnection();

        try {
            $connection->transactional(function () use ($project): void {
                foreach ($project->project_versions ?? [] as $version) {
                    if ($version->status !== 'published') {
                        $this->Projects->ProjectVersions->deleteOrFail($version);
                    }
                }

                $project->status = 'archived';
                $this->Projects->saveOrFail($project);
            });
            $this->Flash->success(__('The project has been archived.'));
        } catch (RuntimeException $exception) {
            $this->Flash->error($exception->getMessage());
        }

        return $this->projectWorkspaceRedirect((int)$project->id);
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

        if ($this->Projects->delete($project)) {
            $this->Flash->success(__('The project has been deleted.'));
        } else {
            $this->Flash->error(__('The project could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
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
            $data['status'] = 'draft';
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
