<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\ORM\Query\SelectQuery;

/**
 * PublicationReportItems Controller
 *
 * @property \App\Model\Table\PublicationReportItemsTable $PublicationReportItems
 */
class PublicationReportItemsController extends AppController
{
    /**
     * Index method
     *
     * @return \Cake\Http\Response|null|void Renders view
     */
    public function index()
    {
        $query = $this->PublicationReportItems->find()
            ->matching('PublicationReports', function (SelectQuery $query): SelectQuery {
                return $query->matching('Projects', function (SelectQuery $query): SelectQuery {
                    return $this->accessibleProjectsQuery($query);
                });
            })
            ->contain(['PublicationReports' => ['Projects', 'ProjectVersions' => ['Projects']]]);
        $publicationReportItems = $this->paginate($query);

        $this->set(compact('publicationReportItems'));
    }

    /**
     * View method
     *
     * @param string|null $id Publication Report Item id.
     * @return \Cake\Http\Response|null|void Renders view
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function view(?string $id = null)
    {
        $publicationReportItem = $this->PublicationReportItems->get($id, contain: ['PublicationReports' => ['Projects', 'ProjectVersions' => ['Projects']]]);
        if ($response = $this->projectAccessDeniedResponse($publicationReportItem->publication_report->project)) {
            return $response;
        }
        $this->set(compact('publicationReportItem'));
    }

    /**
     * Add method
     *
     * @return \Cake\Http\Response|null|void Redirects on successful add, renders view otherwise.
     */
    public function add()
    {
        $this->Flash->error(__('Publication report items are read-only.'));

        return $this->redirect(['controller' => 'PublicationReports', 'action' => 'index']);
    }

    /**
     * Edit method
     *
     * @param string|null $id Publication Report Item id.
     * @return \Cake\Http\Response|null|void Redirects on successful edit, renders view otherwise.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function edit(?string $id = null)
    {
        $this->Flash->error(__('Publication report items are read-only.'));

        return $this->redirect(['controller' => 'PublicationReports', 'action' => 'index']);
    }

    /**
     * Delete method
     *
     * @param string|null $id Publication Report Item id.
     * @return \Cake\Http\Response|null Redirects to index.
     * @throws \Cake\Datasource\Exception\RecordNotFoundException When record not found.
     */
    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $this->Flash->error(__('Publication report items are read-only.'));

        return $this->redirect(['controller' => 'PublicationReports', 'action' => 'index']);
    }
}
