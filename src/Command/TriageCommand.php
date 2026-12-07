<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\TriageService;
use Cake\Chronos\Chronos;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\I18n\Date;
use Sentry\MonitorConfig;
use Sentry\MonitorSchedule;
use Sentry\SentrySdk;
use Sentry\Tracing\SpanContext;
use Sentry\Tracing\SpanStatus;
use Sentry\Tracing\TransactionContext;
use Sentry\Tracing\TransactionSource;
use Throwable;
use function Sentry\captureException;
use function Sentry\startTransaction;
use function Sentry\withMonitor;

/**
 * Triage command.
 */
class TriageCommand extends Command
{
    private const int TARGET_HOUR = 9;

    /**
     * @param \Cake\Console\Arguments $args The command arguments.
     * @param \Cake\Console\ConsoleIo $io The console io
     * @return int|null|void The exit code or null for success
     */
    public function execute(Arguments $args, ConsoleIo $io)
    {
        $transactionContext = TransactionContext::make()
            ->setOp('command')
            ->setName('COMMAND triage')
            ->setSource(TransactionSource::task());

        $transaction = startTransaction($transactionContext);

        SentrySdk::getCurrentHub()->setSpan($transaction);

        try {
            withMonitor(
                slug: 'triage',
                callback: fn() => $this->_execute($args, $io),
                monitorConfig: new MonitorConfig(
                    schedule: new MonitorSchedule(
                        type: MonitorSchedule::TYPE_CRONTAB,
                        value: '0 * * * *',
                    ),
                    checkinMargin: 30,
                    maxRuntime: 15,
                    timezone: 'UTC',
                ),
            );

            $transaction->setStatus(SpanStatus::ok());
        } catch (Throwable $e) {
            $transaction->setStatus(SpanStatus::internalError());
            captureException($e);
        } finally {
            $transaction->finish();
        }
    }

    /**
     * @param \Cake\Console\Arguments $args The command arguments.
     * @param \Cake\Console\ConsoleIo $io The console io
     * @return void
     */
    protected function _execute(Arguments $args, ConsoleIo $io): void
    {
        $io->out('Assigning triage rotations');

        $rotationsTable = $this->fetchTable('TriageRotations');
        $rotations = $rotationsTable->find()->all();

        $triageService = new TriageService();

        $transaction = SentrySdk::getCurrentHub()->getSpan();

        foreach ($rotations as $rotation) {
            $localNow = new Chronos(timezone: $rotation->time_zone);
            if (!$localNow->isMonday() || $localNow->hour !== self::TARGET_HOUR) {
                continue;
            }

            $spanContext = SpanContext::make()
                ->setOp('triage.assign')
                ->setDescription('Assign triage for ' . $rotation->slack_channel_id);
            $span = $transaction->startChild($spanContext);

            SentrySdk::getCurrentHub()->setSpan($span);

            try {
                $error = $triageService->assignWeek($rotation, new Date($localNow->startOfWeek()));
                if ($error !== null) {
                    $triageService->notifyCreator($rotation, $error);
                }

                $io->out('Assigned triage for ' . $rotation->slack_channel_id);

                $span->setStatus(SpanStatus::ok());
            } catch (Throwable $e) {
                captureException($e);
                $span->setStatus(SpanStatus::internalError());
            } finally {
                $span->finish();
            }
        }
        SentrySdk::getCurrentHub()->setSpan($transaction);

        $io->success("\n[DONE]");
    }
}
