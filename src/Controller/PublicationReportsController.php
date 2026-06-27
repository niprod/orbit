<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\ORM\Query\SelectQuery;

/**
 * PublicationReports Controller
 *
 * @property \App\Model\Table\PublicationReportsTable $PublicationReports
 */
class PublicationReportsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->accessibleProjectsQuery($this->PublicationReports->find()->matching('Projects', function (SelectQuery $query): SelectQuery {
            return $this->accessibleProjectsQuery($query);
        }))
            ->contain(['RootProjects', 'Projects', 'ProjectVersions']);
        $publicationReports = $this->paginate($query);

        $this->set(compact('publicationReports'));
    }

    /**
     * View method
     *
     * @param string|null $id Publication Report id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $publicationReport = $this->PublicationReports->get($id, contain: ['RootProjects', 'Projects', 'ProjectVersions' => ['Projects'], 'PublicationReportItems']);
        if ($response = $this->projectAccessDeniedResponse($publicationReport->project)) {
            return $response;
        }
        $this->set(compact('publicationReport'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $this->Flash->error(__('Publication reports are generated automatically.'));

        return $this->redirect(['controller' => 'Projects', 'action' => 'index']);
    }

    /**
     * Edit method
     *
     * @param string|null $id Publication Report id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        $this->Flash->error(__('Publication reports are read-only.'));

        return $this->redirect(['controller' => 'Projects', 'action' => 'index']);
    }

    /**
     * Delete method
     *
     * @param string|null $id Publication Report id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $this->Flash->error(__('Publication reports are read-only.'));

        return $this->redirect(['controller' => 'Projects', 'action' => 'index']);
    }
}
