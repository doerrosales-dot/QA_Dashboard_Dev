<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.trello.key' => null,
            'services.trello.token' => null,
            'services.trello.board_id' => null,
        ]);
    }
}
