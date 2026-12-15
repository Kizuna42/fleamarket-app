<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use LogicException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $db = $app['db']->connection();

        if (!$app->environment('testing') ||
            !(($db->getDriverName() === 'sqlite' && $db->getDatabaseName() === ':memory:') ||
              ($db->getDriverName() === 'mysql' && $db->getDatabaseName() === 'market_test'))) {
            throw new LogicException('テスト専用の SQLite :memory: または MySQL market_test を指定してください。');
        }

        return $app;
    }
}
