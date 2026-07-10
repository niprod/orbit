<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\ORM\Query\SelectQuery;

/**
 * Milestones Controller
 *
 * @property \App\Model\Table\MilestonesTable $Milestones
 */
class MilestonesController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->accessibleProjectsQuery($this->Milestones->find()->matching('Projects', function (SelectQuery $query): SelectQuery {
            return $this->accessibleProjectsQuery($query);
        }))
            ->contain(['Projects', 'ProjectVersions', 'Activities', 'LinkedProgramMilestones']);
        $milestones = $this->paginate($query);

        $this->set(compact('milestones'));
    }

    /**
     * View method
     *
     * @param string|null $id Milestone id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $milestone = $this->Milestones->get($id, contain: ['Projects', 'ProjectVersions' => ['Projects'], 'Activities', 'LinkedProgramMilestones']);
        if ($response = $this->projectAccessDeniedResponse($milestone->project_version->project ?? $milestone->project)) {
            return $response;
        }
        $this->set(compact('milestone'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $milestone = $this->Milestones->newEmptyEntity();
        $redirectVersionId = (int)($this->request->getData('project_version_id') ?? 0);
        if ($this->request->is('post')) {
            $milestone = $this->Milestones->patchEntity($milestone, $this->request->getData());
            if ($redirectVersionId > 0) {
                $version = $this->Milestones->ProjectVersions->get($redirectVersionId, contain: ['Projects']);
                if ($response = $this->projectManageDeniedResponse($version->project)) {
                    return $response;
                }
            }
            if ($this->Milestones->save($milestone)) {
                $this->Flash->success(__('The milestone has been saved.'));

                if ($redirectVersionId > 0) {
                    return $this->redirect(['controller' => 'ProjectVersions', 'action' => 'view', $redirectVersionId]);
                }

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The milestone could not be saved. Please, try again.'));
        }
        $projects = $this->Milestones->Projects->find('list', limit: 200)->all();
        $projectVersions = $this->Milestones->ProjectVersions->find('list', limit: 200)->all();
        $activities = $this->Milestones->Activities->find('list', limit: 200)->all();
        $linkedProgramMilestones = $this->Milestones->LinkedProgramMilestones->find('list', limit: 200)->all();
        $this->set(compact('milestone', 'projects', 'projectVersions', 'activities', 'linkedProgramMilestones'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Milestone id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        $milestone = $this->Milestones->get($id, contain: ['ProjectVersions' => ['Projects']]);
        if ($response = $this->projectManageDeniedResponse($milestone->project_version->project)) {
            return $response;
        }
        $redirectVersionId = (int)($this->request->getData('project_version_id') ?? $milestone->project_version_id);
        if ($this->request->is(['patch', 'post', 'put'])) {
            $milestone = $this->Milestones->patchEntity($milestone, $this->request->getData());
            if ($redirectVersionId > 0) {
                $version = $this->Milestones->ProjectVersions->get($redirectVersionId, contain: ['Projects']);
                if ($response = $this->projectManageDeniedResponse($version->project)) {
                    return $response;
                }
            }
            if ($this->Milestones->save($milestone)) {
                $this->Flash->success(__('The milestone has been saved.'));

                if ($redirectVersionId > 0) {
                    return $this->redirect(['controller' => 'ProjectVersions', 'action' => 'view', $redirectVersionId]);
                }

                return $this->redirect(['action' => 'index']);
            }
            $this->Flash->error(__('The milestone could not be saved. Please, try again.'));
        }
        $projects = $this->Milestones->Projects->find('list', limit: 200)->all();
        $projectVersions = $this->Milestones->ProjectVersions->find('list', limit: 200)->all();
        $activities = $this->Milestones->Activities->find('list', limit: 200)->all();
        $linkedProgramMilestones = $this->Milestones->LinkedProgramMilestones->find('list', limit: 200)->all();
        $this->set(compact('milestone', 'projects', 'projectVersions', 'activities', 'linkedProgramMilestones'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Milestone id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $milestone = $this->Milestones->get($id, contain: ['ProjectVersions' => ['Projects']]);
        if ($response = $this->projectManageDeniedResponse($milestone->project_version->project)) {
            return $response;
        }
        if ($this->Milestones->delete($milestone)) {
            $this->Flash->success(__('The milestone has been deleted.'));
        } else {
            $this->Flash->error(__('The milestone could not be deleted. Please, try again.'));
        }

        return $this->redirect(['action' => 'index']);
    }
}
