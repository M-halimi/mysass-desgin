<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('locale', 5)->default('en');
            $table->string('theme', 10)->default('light');
            $table->foreignId('current_workspace_id')->nullable()->constrained('workspaces')->nullOnDelete();
        });

        DB::table('users')->select(['id', 'name'])->orderBy('id')->get()->each(function (object $user): void {
            $workspaceId = DB::table('workspaces')->insertGetId([
                'name' => Str::of($user->name)->limit(105, '')->append("'s workspace")->toString(),
                'slug' => 'personal-'.$user->id,
                'created_by_user_id' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('workspace_memberships')->insert([
                'workspace_id' => $workspaceId,
                'user_id' => $user->id,
                'role' => 'owner',
                'joined_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('users')->where('id', $user->id)->update([
                'current_workspace_id' => $workspaceId,
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['current_workspace_id']);
            $table->dropColumn(['locale', 'theme', 'current_workspace_id']);
        });
    }
};
