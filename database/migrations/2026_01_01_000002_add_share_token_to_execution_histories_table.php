<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('execution_histories', function (Blueprint $table) {
            $table->string('share_token', 64)->nullable()->unique()->after('user_id');
        });

        DB::table('execution_histories')
            ->whereNull('share_token')
            ->orderBy('id')
            ->each(function (object $row): void {
                DB::table('execution_histories')
                    ->where('id', $row->id)
                    ->update(['share_token' => (string) Str::uuid()]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('execution_histories', function (Blueprint $table) {
            $table->dropUnique(['share_token']);
            $table->dropColumn('share_token');
        });
    }
};
