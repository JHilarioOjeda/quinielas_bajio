<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Impide que RefreshDatabase borre una base real (p. ej. con config en cache). */
    protected function setUpTraits()
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException('Las pruebas solo pueden correr sobre SQLite en memoria.');
        }

        return parent::setUpTraits();
    }
}
