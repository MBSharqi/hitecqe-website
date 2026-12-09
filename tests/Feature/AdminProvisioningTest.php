<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class AdminProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_seeder_creates_no_users_or_demo_content(): void
    {
        $this->seed();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('testimonials', 0);
    }

    public function test_demo_seeder_refuses_production(): void
    {
        $this->app->instance('env', 'production');

        $this->expectException(RuntimeException::class);
        $this->artisan('db:seed', ['--class' => DemoContentSeeder::class, '--force' => true])->run();
    }

    public function test_default_provisioning_requires_a_confirmed_twelve_character_password(): void
    {
        $shortPassword = Str::random(7).'aA1!';
        $this->artisan('app:create-admin')
            ->expectsQuestion('Password', $shortPassword)
            ->expectsQuestion('Confirm password', $shortPassword)
            ->assertFailed();

        $password = Str::random(8).'aA1!';
        $this->artisan('app:create-admin')
            ->expectsQuestion('Password', $password)
            ->expectsQuestion('Confirm password', $password.'x')
            ->assertFailed();
        $this->assertDatabaseCount('users', 0);

        $this->artisan('app:create-admin')
            ->expectsQuestion('Password', $password)
            ->expectsQuestion('Confirm password', $password)
            ->assertSuccessful();

        $user = User::query()->sole();
        $this->assertSame('hitecqesolutions@gmail.com', $user->email);
        $this->assertSame('Hitecqe Admin', $user->name);
        $this->assertTrue($user->is_admin);
        $this->assertTrue(Hash::check($password, $user->password));
    }

    public function test_provisioning_an_existing_email_updates_the_same_account_and_revokes_its_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        DB::table('sessions')->insert([
            'id' => Str::random(40),
            'user_id' => $user->id,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $password = Str::random(24).'aA1!';
        $this->artisan('app:create-admin', [
            '--email' => strtoupper($user->email),
            '--name' => 'Site owner',
        ])
            ->expectsQuestion('Password', $password)
            ->expectsQuestion('Confirm password', $password)
            ->assertSuccessful();

        $user->refresh();
        $this->assertDatabaseCount('users', 1);
        $this->assertSame('Site owner', $user->name);
        $this->assertTrue($user->is_admin);
        $this->assertNull($user->remember_token);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    }

    public function test_non_interactive_provisioning_requires_a_password_and_can_read_the_environment_file(): void
    {
        $environmentFile = tempnam(sys_get_temp_dir(), 'hitecqe-admin-');
        $this->app->useEnvironmentPath(dirname($environmentFile))->loadEnvironmentFrom(basename($environmentFile));

        try {
            $this->artisan('app:create-admin', ['--no-interaction' => true])
                ->expectsOutput('Set ADMIN_INITIAL_PASSWORD when running with --no-interaction.')
                ->assertFailed();
            $this->assertDatabaseCount('users', 0);

            $password = Str::random(24).'aA1!#$';
            file_put_contents($environmentFile, "ADMIN_INITIAL_PASSWORD='{$password}'\n");

            $this->artisan('app:create-admin', ['--no-interaction' => true])
                ->assertSuccessful();

            $admin = User::query()->sole();
            $this->assertTrue($admin->is_admin);
            $this->assertTrue(Hash::check($password, $admin->password));
        } finally {
            unlink($environmentFile);
        }
    }
}
