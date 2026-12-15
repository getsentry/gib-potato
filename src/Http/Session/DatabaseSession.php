<?php
declare(strict_types=1);

namespace App\Http\Session;

use Cake\Http\Session\DatabaseSession as CakeDatabaseSession;
use Override;
use SessionUpdateTimestampHandlerInterface;

/**
 * Database session handler that lets PHP's strict mode reject unknown session IDs.
 *
 * Without validateId(), strict mode accepts any ID from the cookie and
 * write() fails once the ID doesn't fit the sessions.id column.
 */
class DatabaseSession extends CakeDatabaseSession implements SessionUpdateTimestampHandlerInterface
{
    /**
     * Matches the characters PHP uses for session IDs and the length of sessions.id.
     */
    private const string ID_PATTERN = '/^[a-zA-Z0-9,-]{1,40}$/';

    /**
     * @inheritDoc
     */
    #[Override]
    public function validateId(string $id): bool
    {
        if (!preg_match(self::ID_PATTERN, $id)) {
            return false;
        }

        $pkField = $this->_table->getPrimaryKey();
        assert(is_string($pkField));

        return $this->_table->exists([$pkField => $id]);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }
}
