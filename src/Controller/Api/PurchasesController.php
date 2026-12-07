<?php
declare(strict_types=1);

namespace App\Controller\Api;

use Cake\Http\Response;

/**
 * @property \Authentication\Controller\Component\AuthenticationComponent $Authentication
 */
class PurchasesController extends ApiController
{
    /**
     * @return \Cake\Http\Response
     */
    public function get(): Response
    {
        $purchasesTable = $this->fetchTable('Purchases');
        $purchases = $purchasesTable->find()
            ->where([
                'OR' => [
                    [
                        'user_id' => $this->Authentication->getIdentityData('id'),
                        'presentee_id IS' => null,
                    ],
                    [
                        'user_id !=' => $this->Authentication->getIdentityData('id'),
                        'presentee_id' => $this->Authentication->getIdentityData('id'),
                    ],
                ],
            ])
            ->orderBy(['created' => 'DESC'])
            ->all();

        return $this->response
            ->withStatus(200)
            ->withType('json')
            ->withStringBody(json_encode($purchases));
    }
}
