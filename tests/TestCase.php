<?php

namespace Tests;

use App\Services\TenantDatabaseManager;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        TenantDatabaseManager::resetTestingEnvironment();
        TenantDatabaseManager::ensureTestingCentralPdoSynced();
    }

    protected function tearDown(): void
    {
        TenantDatabaseManager::cleanupTestingDatabases();

        parent::tearDown();
    }
}
