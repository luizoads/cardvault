
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            $table->string('avatar_path')->nullable();
            $table->string('bio', 500)->nullable();
            $table->string('collection_visibility', 10)->default('friends');

            $table->timestamps();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE user_profiles ADD CONSTRAINT user_profiles_collection_visibility_check CHECK (collection_visibility IN ('public', 'friends', 'private'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_profiles');
    }
};
