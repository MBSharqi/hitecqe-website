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

    public function test_provisioning_rejects_a_weak_password_and_creates_an_admin_with_a_strong_one(): void
    {
        $email = 'owner@example.test';
        $this->artisan('app:create-admin')
            ->expectsQuestion('Email address', $email)
            ->expectsQuestion('Name', 'Site owner')
            ->expectsQuestion('Password', 'weak')
            ->expectsQuestion('Confirm password', 'weak')
            ->assertFailed();
        $this->assertDatabaseCount('users', 0);

        $password = Str::random(24).'aA1!';
        $this->artisan('app:create-admin')
            ->expectsQuestion('Email address', $email)
            ->expectsQuestion('Name', 'Site owner')
            ->expectsQuestion('Password', $password)
            ->expectsQuestion('Confirm password', $password)
            ->assertSuccessful();

        $user = User::query()->where('email', $email)->sole();
        $this->assertTrue($user->is_admin);
        $this->assertTrue(Hash::check($password, $user->password));
    }

    public function test_replacing_an_existing_account_is_explicit_and_revokes_its_database_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        DB::table('sessions')->insert([
            'id' => Str::random(40),
            'user_id' => $user->id,
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->artisan('app:create-admin')
            ->expectsQuestion('Email address', $user->email)
            ->expectsQuestion('Name', $user->name)
            ->assertFailed();
        $this->assertFalse($user->fresh()->is_admin);

        $password = Str::random(24).'aA1!';
        $this->artisan('app:create-admin', ['--replace-existing' => true])
            ->expectsQuestion('Email address', $user->email)
            ->expectsQuestion('Name', $user->name)
            ->expectsQuestion('Password', $password)
            ->expectsQuestion('Confirm password', $password)
            ->assertSuccessful();

        $user->refresh();
        $this->assertTrue($user->is_admin);
        $this->assertNull($user->remember_token);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    }
}
