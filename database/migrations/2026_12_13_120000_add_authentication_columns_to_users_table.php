<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $addUsername = ! Schema::hasColumn('users', 'username');
        $addRole = ! Schema::hasColumn('users', 'role');
        $addSuspendedAt = ! Schema::hasColumn('users', 'suspended_at');

        if ($addUsername || $addRole || $addSuspendedAt) {
            Schema::table('users', function (Blueprint $table) use ($addUsername, $addRole, $addSuspendedAt): void {
                if ($addUsername) {
                    $table->string('username', 30)->nullable()->after('id');
                }

                if ($addRole) {
                    $table->string('role', 20)->default('user')->index();
                }

                if ($addSuspendedAt) {
                    $table->timestamp('suspended_at')->nullable();
                }
            });
        }

        if ($addUsername) {
            DB::table('users')
                ->whereNull('username')
                ->orderBy('id')
                ->chunkById(500, function ($users): void {
                    foreach ($users as $user) {
                        DB::table('users')
                            ->where('id', $user->id)
                            ->update(['username' => 'legacy-'.$user->id]);
                    }
                });

            Schema::table('users', function (Blueprint $table): void {
                $table->string('username', 30)->nullable(false)->change();
                $table->unique('username');
            });
        }

        if ($addRole && in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('user', 'admin'))");
        }
    }

    public function down(): void
    {
        $dropUsername = Schema::hasColumn('users', 'username');
        $dropRole = Schema::hasColumn('users', 'role');
        $dropSuspendedAt = Schema::hasColumn('users', 'suspended_at');

        if (! $dropUsername && ! $dropRole && ! $dropSuspendedAt) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($dropUsername, $dropRole, $dropSuspendedAt): void {
            if ($dropUsername) {
                $table->dropUnique('users_username_unique');
                $table->dropColumn('username');
            }

            if ($dropRole) {
                $table->dropIndex('users_role_index');
                $table->dropColumn('role');
            }

            if ($dropSuspendedAt) {
                $table->dropColumn('suspended_at');
            }
        });
    }
};
