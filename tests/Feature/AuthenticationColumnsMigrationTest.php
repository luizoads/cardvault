<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthenticationColumnsMigrationTest extends TestCase
{
    public function test_it_adds_authentication_columns_to_an_existing_users_table(): void
    {
        config([
            'database.connections.legacy_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ],
        ]);
        DB::setDefaultConnection('legacy_test');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('remember_token', 100)->nullable();
            $table->timestamps();
        });

        $userId = DB::table('users')->insertGetId([
            'name' => 'Existing User',
            'email' => 'existing@example.com',
            'password' => 'hashed-password',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_13_120000_add_authentication_columns_to_users_table.php');
        $migration->up();

        $user = DB::table('users')->find($userId);

        $this->assertSame('legacy-'.$userId, $user->username);
        $this->assertSame('user', $user->role);
        $this->assertNull($user->suspended_at);
    }
}
