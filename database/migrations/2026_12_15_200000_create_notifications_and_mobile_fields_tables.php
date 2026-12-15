<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('challans', function (Blueprint $table) {
            if (! Schema::hasColumn('challans', 'client_reference')) {
                $table->string('client_reference', 64)->nullable()->after('psid');
                $table->index(['officer_id', 'client_reference'], 'idx_challans_officer_client_ref');
            }
            if (! Schema::hasColumn('challans', 'evidence_photo_path')) {
                $table->string('evidence_photo_path')->nullable()->after('client_reference');
            }
        });

        Schema::table('warnings', function (Blueprint $table) {
            if (! Schema::hasColumn('warnings', 'client_reference')) {
                $table->string('client_reference', 64)->nullable()->after('remarks');
                $table->index(['officer_id', 'client_reference'], 'idx_warnings_officer_client_ref');
            }
            if (! Schema::hasColumn('warnings', 'evidence_photo_path')) {
                $table->string('evidence_photo_path')->nullable()->after('client_reference');
            }
        });
    }

    public function down(): void
    {
        Schema::table('warnings', function (Blueprint $table) {
            if (Schema::hasColumn('warnings', 'client_reference')) {
                $table->dropIndex('idx_warnings_officer_client_ref');
                $table->dropColumn('client_reference');
            }
            if (Schema::hasColumn('warnings', 'evidence_photo_path')) {
                $table->dropColumn('evidence_photo_path');
            }
        });

        Schema::table('challans', function (Blueprint $table) {
            if (Schema::hasColumn('challans', 'client_reference')) {
                $table->dropIndex('idx_challans_officer_client_ref');
                $table->dropColumn('client_reference');
            }
            if (Schema::hasColumn('challans', 'evidence_photo_path')) {
                $table->dropColumn('evidence_photo_path');
            }
        });

        Schema::dropIfExists('notifications');
    }
};
