<?php
declare(strict_types=1);

namespace App\Sentry;

use Cake\Database\Connection;
use Cake\Database\Driver;
use Cake\Database\StatementInterface;
use Sentry\SentrySdk;
use Sentry\Tracing\SpanContext;
use function Sentry\instrument;
use function Sentry\setEndCallback;
use function Sentry\setStartCallback;

const CAKEPHP_DB_ORIGIN = 'auto.db.cakephp';
const DB_SYSTEM = 'postgresql';
const QUERY_OP = 'db.sql.query';
const TRANSACTION_OP = 'db.sql.transaction';

if (function_exists('\Sentry\instrument')) {
    // The tracer extension only reports timings; these callbacks turn them into spans.
    setStartCallback(static function (array $data): ?array {
        $scope = SentrySdk::getIsolationScope();
        $parent = $scope->getSpan();
        if ($parent === null || $parent->getSampled() !== true) {
            return null;
        }

        $metadata = $data['metadata'];
        $description = is_string($metadata['description'] ?? null) ? $metadata['description'] : $data['name'];
        $op = is_string($metadata['op'] ?? null) ? $metadata['op'] : 'function';
        $origin = is_string($metadata['origin'] ?? null) ? $metadata['origin'] : 'auto.php.tracer';
        unset($metadata['description'], $metadata['op'], $metadata['origin']);

        $span = $parent->startChild(
            SpanContext::make()
                ->setDescription($description)
                ->setOp($op)
                ->setOrigin($origin)
                ->setData($metadata)
                ->setStartTimestamp($data['start_time']),
        );
        $scope->setSpan($span);

        return [$parent, $span];
    });

    setEndCallback(static function (array $data, ?array $state): void {
        if ($state === null) {
            return;
        }

        /** @var array{\Sentry\Tracing\Span, \Sentry\Tracing\Span} $state */
        [$parent, $span] = $state;
        $statusCode = $data['metadata']['http.response.status_code'] ?? null;
        if (is_int($statusCode)) {
            $span->setHttpStatus($statusCode)
                ->setData(['http.response.status_code' => $statusCode]);
        }

        $span->finish($data['end_time']);
        SentrySdk::getIsolationScope()->setSpan($parent);
    });

    instrument(
        'executeStatement',
        class: Driver::class,
        op: QUERY_OP,
        origin: CAKEPHP_DB_ORIGIN,
        attributes: [
            'db.system' => DB_SYSTEM,
        ],
        preprocessing: static function (StatementInterface $statement, ?array $params = null): array {
            $sql = $statement->queryString();
            $query = trim(preg_replace('/\s+/', ' ', $sql) ?? $sql);
            // Handle parenthesized statements like "(SELECT ...)" and capture the SQL operation.
            $operation = preg_match('/^\(*(\w+)/', $query, $matches) === 1
                ? strtoupper($matches[1])
                : 'QUERY';

            return [
                'description' => $query,
                'db.operation' => $operation,
                'db.query.text' => $query,
                'db.query.parameter_count' => count($params ?? $statement->getBoundParams()),
            ];
        },
    );

    instrument(
        'exec',
        class: Driver::class,
        op: QUERY_OP,
        origin: CAKEPHP_DB_ORIGIN,
        attributes: [
            'db.system' => DB_SYSTEM,
        ],
        preprocessing: static function (string $sql): array {
            $query = trim(preg_replace('/\s+/', ' ', $sql) ?? $sql);
            // Handle parenthesized statements like "(SELECT ...)" and capture the SQL operation.
            $operation = preg_match('/^\(*(\w+)/', $query, $matches) === 1
                ? strtoupper($matches[1])
                : 'QUERY';

            return [
                'description' => $query,
                'db.operation' => $operation,
                'db.query.text' => $query,
                'db.query.parameter_count' => 0,
            ];
        },
    );

    instrument(
        'transactional',
        class: Connection::class,
        description: 'TRANSACTION',
        op: TRANSACTION_OP,
        origin: CAKEPHP_DB_ORIGIN,
        attributes: [
            'db.system' => DB_SYSTEM,
            'db.operation' => 'TRANSACTION',
        ],
    );
}
