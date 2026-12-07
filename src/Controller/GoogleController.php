<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\GoogleCalendarService;
use Cake\Event\EventInterface;
use function Cake\Core\toString;

/**
 * @property \Authentication\Controller\Component\AuthenticationComponent $Authentication
 */
class GoogleController extends AppController
{
    /**
     * @inheritDoc
     */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);

        $this->Authentication->allowUnauthenticated(['callback']);
    }

    /**
     * @return void
     */
    public function callback(): void
    {
        $state = toString($this->request->getQuery('state'));
        $code = toString($this->request->getQuery('code'));

        if ($state === null || $code === null) {
            $this->response = $this->response->withStatus(400);
            $this->set('connected', false);

            return;
        }

        $calendarService = new GoogleCalendarService();

        $connected = $calendarService->connect(
            state: $state,
            code: $code,
        );

        $this->set('connected', $connected);
    }
}
