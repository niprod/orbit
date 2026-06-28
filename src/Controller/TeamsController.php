<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * Teams Controller
 *
 * @property \App\Model\Table\TeamsTable $Teams
 */
class TeamsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->Teams->find()
            ->contain(['Departments', 'Services' => ['Departments']])
            ->orderBy([
                'Departments.name' => 'ASC',
                'Services.name' => 'ASC',
                'Teams.name' => 'ASC',
            ]);
        $teams = $this->paginate($query);

        $this->set(compact('teams'));
    }

    /**
     * View method
     *
     * @param string|null $id Team id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $team = $this->Teams->get($id, contain: ['Departments', 'Services', 'Projects', 'EmployeeTeamAssignments']);
        $this->set(compact('team'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $team = $this->Teams->newEmptyEntity();
        if ($this->request->is('post')) {
            $team = $this->Teams->patchEntity($team, $this->request->getData());
            if (!$this->canManageTeam($team)) {
                $this->Flash->error(__('Vous ne pouvez pas gérer une équipe dans ce périmètre.'));

                return $this->redirectAfterTeamChange();
            } elseif ($this->Teams->save($team)) {
                $this->Flash->success(__('L’équipe a été enregistrée.'));

                return $this->redirectAfterTeamChange();
            } else {
                $this->Flash->error(__('L’équipe n’a pas pu être enregistrée. Vérifiez le formulaire.'));
            }
        }
        $departments = $this->manageableDepartmentOptions();
        $services = $this->manageableServiceOptions();
        $this->set(compact('team', 'departments', 'services'));
    }

    /**
     * Edit method
     *
     * @param string|null $id Team id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        $team = $this->Teams->get($id, contain: ['Departments', 'Services' => ['Departments']]);
        if (!$this->canManageTeam($team)) {
            $this->Flash->error(__('Vous ne pouvez pas gérer cette équipe.'));

            return $this->redirectAfterTeamChange();
        }
        if ($this->request->is(['patch', 'post', 'put'])) {
            $team = $this->Teams->patchEntity($team, $this->request->getData());
            if (!$this->canManageTeam($team)) {
                $this->Flash->error(__('Vous ne pouvez pas déplacer cette équipe dans ce périmètre.'));
            } elseif ($this->Teams->save($team)) {
                $this->Flash->success(__('L’équipe a été enregistrée.'));

                return $this->redirectAfterTeamChange();
            } else {
                $this->Flash->error(__('L’équipe n’a pas pu être enregistrée. Vérifiez le formulaire.'));
            }
        }
        $departments = $this->manageableDepartmentOptions();
        $services = $this->manageableServiceOptions();
        $this->set(compact('team', 'departments', 'services'));
    }

    /**
     * Delete method
     *
     * @param string|null $id Team id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $team = $this->Teams->get($id, contain: ['Departments', 'Services' => ['Departments']]);
        if (!$this->canManageTeam($team)) {
            $this->Flash->error(__('Vous ne pouvez pas supprimer cette équipe.'));
        } elseif ($this->Teams->delete($team)) {
            $this->Flash->success(__('L’équipe a été supprimée.'));
        } else {
            $this->Flash->error(__('L’équipe n’a pas pu être supprimée. Elle est peut-être utilisée par des projets ou des affectations.'));
        }

        return $this->redirectAfterTeamChange();
    }

    private function redirectAfterTeamChange()
    {
        $returnUrl = (string)$this->request->getData('return_url', '');
        if ($returnUrl !== '') {
            return $this->redirect($returnUrl);
        }

        return $this->redirect(['action' => 'index']);
    }

    private function manageableDepartmentOptions(): array
    {
        $options = [];
        $departments = $this->Teams->Departments->find()
            ->orderBy(['Departments.name' => 'ASC'])
            ->all();

        foreach ($departments as $department) {
            if ($this->canManageTeam(['department_id' => (int)$department->id, 'service_id' => null])) {
                $options[(int)$department->id] = $department->name;
            }
        }

        return $options;
    }

    private function manageableServiceOptions(): array
    {
        $options = [];
        $services = $this->Teams->Services->find()
            ->contain(['Departments'])
            ->orderBy(['Departments.name' => 'ASC', 'Services.name' => 'ASC'])
            ->all();

        foreach ($services as $service) {
            if ($this->canManageTeam(['department_id' => null, 'service_id' => (int)$service->id, 'service' => $service])) {
                $departmentName = $service->department !== null ? $service->department->name . ' - ' : '';
                $options[(int)$service->id] = $departmentName . $service->name;
            }
        }

        return $options;
    }
}
