<?php

namespace Tests;

use MongoDB\Laravel\Connection;

trait RefreshDatabase
{
    /**
     * Drop all application collections so each test starts with an empty MongoDB database.
     */
    protected function refreshDatabase(): void
    {
        /** @var Connection $connection */
        $connection = $this->app->make('db')->connection(config('database.default'));

        $database = $connection->getDatabase();

        foreach ($database->listCollectionNames() as $collectionName) {
            if (str_starts_with((string) $collectionName, 'system.')) {
                continue;
            }

            $database->dropCollection((string) $collectionName);
        }
    }

    public function refreshDatabaseBeforeEachTest(): void
    {
        $this->beforeApplicationDestroyed(function (): void {
            $this->refreshDatabase();
        });

        $this->refreshDatabase();
    }

    /**
     * Hook used by PHPUnit when the trait is present (via TestCase::setUpTraits).
     */
    protected function setUpTraits(): void
    {
        $uses = array_flip(class_uses_recursive(static::class));

        if (isset($uses[RefreshDatabase::class])) {
            $this->refreshDatabaseBeforeEachTest();
        }

        parent::setUpTraits();
    }
}
