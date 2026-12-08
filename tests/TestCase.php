<?php

namespace Tests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase; // rebuilds mems_test, never mems_db

    /** @param array<string, mixed> $attributes */
    protected function user(Role $role, array $attributes = []): User
    {
        return User::factory()->role($role)->create($attributes)->fresh(); // as loaded from the database
    }
}
