<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected bool $authenticateDesk = true;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.trello.key' => null,
            'services.trello.token' => null,
            'services.trello.board_id' => null,
            'desk.password' => $this->authenticateDesk ? 'test-desk-password' : null,
        ]);

        if ($this->authenticateDesk) {
            $this->withSession([
                'desk.authenticated' => true,
                'desk.actor_name' => 'Test Operator',
                'desk.actor_role' => 'QA Engineer',
            ]);
        }
    }
}
