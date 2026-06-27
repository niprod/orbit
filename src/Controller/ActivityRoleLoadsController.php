<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Http\Response;
use Cake\ORM\Query\SelectQuery;

/**
 * ActivityRoleLoads Controller
 *
 * @property \App\Model\Table\ActivityRoleLoadsTable $ActivityRoleLoads
 */
class ActivityRoleLoadsController extends AppController
{
    /**
     * Autosave a monthly role load from the project version grid.
     *
     * @return \Cake\Http\Response
     */
    public function autosave(): Response
    {
        $this->request->allowMethod(['patch', 'post', 'put']);

        $data = $this->request->getData();
        $activityId = isset($data['activity_id']) ? (int)$data['activity_id'] : 0;
        $roleId = isset($data['role_id']) ? (int)$data['role_id'] : 0;
        $monthKey = trim((string)($data['month_key'] ?? ''));
        $loadValue = $data['load_value'] ?? null;

        if ($activityId <= 0 || $roleId <= 0) {
            return $this->jsonResponse(false, __('Activity and role are required.'), 422);
        }
        if (!$this->isValidMonthKey($monthKey)) {
            return $this->jsonResponse(false, __('The month must use the YYYY-MM format.'), 422);
        }
        if (!is_numeric($loadValue) || (float)$loadValue < 0) {
            return $this->jsonResponse(false, __('The load value must be greater than or equal to 0.'), 422);
        }
        if (!$this->ActivityRoleLoads->Activities->exists(['Activities.id' => $activityId])) {
            return $this->jsonResponse(false, __('The selected activity does not exist.'), 404);
        }

        $activity = $this->ActivityRoleLoads->Activities->get($activityId, contain: [
            'ChildActivities',
            'Projects',
            'ProjectVersions' => ['Projects'],
        ]);
        $project = $activity->project ?? $activity->project_version->project;

        if (!$this->canManageProject($project)) {
            return $this->jsonResponse(false, __('You do not have permission to manage this project.'), 403);
        }
        if ($activity->project_version === null || $activity->project_version->status !== 'draft') {
            return $this->jsonResponse(false, __('Role load entries can only be changed in a draft version.'), 422);
        }
        if (($activity->child_activities ?? []) !== []) {
            return $this->jsonResponse(false, __('Role load entries are only allowed on leaf activities.'), 422);
        }
        if (!$this->activityCoversMonth($activity->start_date, $activity->end_date, $monthKey)) {
            return $this->jsonResponse(false, __('This month is outside the activity dates.'), 422);
        }
        if (!$this->ActivityRoleLoads->Roles->exists(['Roles.id' => $roleId])) {
            return $this->jsonResponse(false, __('The selected role does not exist.'), 422);
        }

        $load = $this->ActivityRoleLoads->find()
            ->where([
                'activity_id' => $activityId,
                'role_id' => $roleId,
                'month_key' => $monthKey,
            ])
            ->first();
        if ($load === null) {
            $load = $this->ActivityRoleLoads->newEmptyEntity();
        }

        $load = $this->ActivityRoleLoads->patchEntity($load, [
            'activity_id' => $activityId,
            'role_id' => $roleId,
            'month_key' => $monthKey,
            'load_value' => (float)$loadValue,
        ]);

        if (!$this->ActivityRoleLoads->save($load)) {
            return $this->jsonResponse(false, __('The activity role load could not be saved.'), 422, [
                'errors' => $load->getErrors(),
            ]);
        }

        return $this->jsonResponse(true, __('Saved'), 200, [
            'id' => $load->id,
            'activity_id' => $load->activity_id,
            'role_id' => $load->role_id,
            'month_key' => $load->month_key,
            'load_value' => (float)$load->load_value,
        ]);
    }

    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->ActivityRoleLoads->find()
            ->matching('Activities', function (SelectQuery $query): SelectQuery {
                return $query->matching('Projects', function (SelectQuery $query): SelectQuery {
                    return $this->accessibleProjectsQuery($query);
                });
            })
            ->contain(['Activities' => ['Projects', 'ProjectVersions' => ['Projects']], 'Roles']);
        $activityRoleLoads = $this->paginate($query);

        $this->set(compact('activityRoleLoads'));
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function jsonResponse(bool $success, string $message, int $status = 200, array $extra = []): Response
    {
        $payload = ['success' => $success, 'message' => $message] + $extra;

        return $this->response
            ->withStatus($status)
            ->withType('application/json')
            ->withStringBody((string)json_encode($payload));
    }

    private function isValidMonthKey(string $monthKey): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})$/', $monthKey, $matches)) {
            return false;
        }

        return checkdate((int)$matches[2], 1, (int)$matches[1]);
    }

    private function activityCoversMonth($startDate, $endDate, string $monthKey): bool
    {
        if ($startDate === null || $endDate === null) {
            return true;
        }

        $month = new \DateTimeImmutable($monthKey . '-01');
        $start = new \DateTimeImmutable($startDate->format('Y-m-01'));
        $end = new \DateTimeImmutable($endDate->format('Y-m-01'));

        return $month >= $start && $month <= $end;
    }

    /**
     * View method
     *
     * @param string|null $id Activity Role Load id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $activityRoleLoad = $this->ActivityRoleLoads->get($id, contain: ['Activities' => ['Projects', 'ProjectVersions' => ['Projects']], 'Roles']);
        if ($response = $this->projectAccessDeniedResponse($activityRoleLoad->activity->project ?? $activityRoleLoad->activity->project_version->project)) {
            return $response;
        }
        $this->set(compact('activityRoleLoad'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $activityRoleLoad = $this->ActivityRoleLoads->newEmptyEntity();
        if ($this->request->is('post')) {
            $activityRoleLoad = $this->ActivityRoleLoads->patchEntity($activityRoleLoad, $this->request->getData());
            if (isset($activityRoleLoad->activity_id)) {
                $activity = $this->ActivityRoleLoads->Activities->get((int)$activityRoleLoad->activity_id, contain: ['Projects', 'ProjectVersions' => ['Projects']]);
                if ($response = $this->projectManageDeniedResponse($activity->project ?? $activity->project_version->project)) {
                    return $response;
                }
            }
            if ($this->ActivityRoleLoads->save($activityRoleLoad)) {
                $this->Flash->success(__('The activity role load has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The activity role load could not be saved. Please, try again.'));
        }
        $activities = $this->ActivityRoleLoads->Activities->find('list', limit: 200)->all();
        $roles = $this->ActivityRoleLoads->Roles->find('list', limit: 200)->all();
        $this->set(compact('activityRoleLoad', 'activities', 'roles'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Activity Role Load id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        $activityRoleLoad = $this->ActivityRoleLoads->get($id, contain: ['Activities' => ['Projects', 'ProjectVersions' => ['Projects']]]);
        if ($response = $this->projectManageDeniedResponse($activityRoleLoad->activity->project ?? $activityRoleLoad->activity->project_version->project)) {
            return $response;
        }
        if ($this->request->is(['patch', 'post', 'put'])) {
            $activityRoleLoad = $this->ActivityRoleLoads->patchEntity($activityRoleLoad, $this->request->getData());
            if (isset($activityRoleLoad->activity_id)) {
                $activity = $this->ActivityRoleLoads->Activities->get((int)$activityRoleLoad->activity_id, contain: ['Projects', 'ProjectVersions' => ['Projects']]);
                if ($response = $this->projectManageDeniedResponse($activity->project ?? $activity->project_version->project)) {
                    return $response;
                }
            }
            if ($this->ActivityRoleLoads->save($activityRoleLoad)) {
                $this->Flash->success(__('The activity role load has been saved.'));

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The activity role load could not be saved. Please, try again.'));
        }
        $activities = $this->ActivityRoleLoads->Activities->find('list', limit: 200)->all();
        $roles = $this->ActivityRoleLoads->Roles->find('list', limit: 200)->all();
        $this->set(compact('activityRoleLoad', 'activities', 'roles'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Activity Role Load id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $activityRoleLoad = $this->ActivityRoleLoads->get($id, contain: ['Activities' => ['Projects', 'ProjectVersions' => ['Projects']]]);
        if ($response = $this->projectManageDeniedResponse($activityRoleLoad->activity->project ?? $activityRoleLoad->activity->project_version->project)) {
            return $response;
        }
        if ($this->ActivityRoleLoads->delete($activityRoleLoad)) {
            $this->Flash->success(__('The activity role load has been deleted.'));
        } else {
            $this->Flash->error(__('The activity role load could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
