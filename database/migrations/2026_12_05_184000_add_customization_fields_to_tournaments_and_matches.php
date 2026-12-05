<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tournaments', function (Blueprint $table) {
            $table->json('settings')->nullable()->after('organizer_id');
            $table->string('invite_code', 16)->nullable()->unique()->after('settings');
        });

        Schema::table('matches', function (Blueprint $table) {
            $table->json('details')->nullable()->after('scheduled_at');
            $table->string('evidence_path')->nullable()->after('details');
            $table->foreignId('reported_by_team_id')
                ->nullable()
                ->after('evidence_path')
                ->constrained('teams')
                ->nullOnDelete();
            $table->string('confirmation_status')->default('approved')->after('reported_by_team_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('matches', function (Blueprint $table) {
            $table->dropForeign(['reported_by_team_id']);
            $table->dropColumn([
                'details',
                'evidence_path',
                'reported_by_team_id',
                'confirmation_status',
            ]);
        });

        Schema::table('tournaments', function (Blueprint $table) {
            $table->dropUnique(['invite_code']);
            $table->dropColumn([
                'settings',
                'invite_code',
            ]);
        });
    }
};
