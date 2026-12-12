<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 40)->default('operator_bpbd')->after('email');
            }
            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)->nullable()->after('role');
            }
            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('phone');
            }
            if (! Schema::hasColumn('users', 'last_login_at')) {
                $table->dateTime('last_login_at')->nullable()->after('is_active');
            }
        });

        if (! Schema::hasTable('api_usage_logs')) {
            Schema::create('api_usage_logs', function (Blueprint $table) {
                $table->id();
                $table->string('method', 10);
                $table->string('endpoint', 180)->index('idx_api_endpoint');
                $table->string('query_string', 255)->nullable();
                $table->unsignedSmallInteger('status_code')->default(200)->index('idx_api_status');
                $table->unsignedInteger('duration_ms')->default(0);
                $table->string('ip_address', 45)->nullable();
                $table->string('source_type', 30)->default('web_browser')->index('idx_api_source');
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('created_at')->useCurrent()->index('idx_api_created');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('api_usage_logs');
        Schema::table('users', function (Blueprint $table) {
            foreach (['role', 'phone', 'is_active', 'last_login_at'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
