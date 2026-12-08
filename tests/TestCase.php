<?php

namespace Tests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase; // rebuilds mems_test, never mems_db

    /** Stops before RefreshDatabase can empty the wrong database, for example after "php artisan config:cache". */
    public function createApplication()
    {
        $app = parent::createApplication();

        if ($app->make('db')->getDatabaseName() !== 'mems_test') {
            exit("\nTests stopped: they must run on mems_test. Run \"php artisan config:clear\" and try again.\n");
        }

        return $app;
    }

    /** @param array<string, mixed> $attributes */
    protected function user(Role $role, array $attributes = []): User
    {
        return User::factory()->role($role)->create($attributes)->fresh(); // as loaded from the database
    }

    /** A real 1x1 PNG. Built by hand because XAMPP ships with PHP's GD extension switched off. */
    protected function png(string $name = 'fault.png'): UploadedFile
    {
        return $this->upload($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        ));
    }

    /**
     * An upload backed by a real file. Laravel's fake files report the type their name
     * suggests, which would hide whether the app checks the actual content.
     */
    protected function upload(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'mems');
        file_put_contents($path, $content);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return new UploadedFile($path, $name, test: true);
    }

    /** A server error always fails the test, even if the test only looks at validation messages. */
    protected function createTestResponse($response, $request)
    {
        $result = parent::createTestResponse($response, $request);

        if ($result->getStatusCode() >= 500) {
            throw $result->exception ?? new \RuntimeException("Server error on {$request->path()}");
        }

        return $result;
    }
}
