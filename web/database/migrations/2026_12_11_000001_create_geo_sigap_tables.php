<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('api_cache')) {
            Schema::create('api_cache', function (Blueprint $table) {
                $table->string('cache_key', 160)->primary();
                $table->longText('payload');
                $table->dateTime('fetched_at');
            });
        }

        if (! Schema::hasTable('population_zones')) {
            Schema::create('population_zones', function (Blueprint $table) {
                $table->increments('id');
                $table->string('zone_code', 40)->unique();
                $table->string('zone_category', 30)->default('dekat_gunung')->index('idx_pop_cat');
                $table->string('kecamatan', 100);
                $table->string('desa', 100);
                $table->string('kab_kota', 100);
                $table->string('provinsi', 80);
                $table->decimal('latitude', 10, 6);
                $table->decimal('longitude', 10, 6);
                $table->unsignedInteger('total_penduduk')->default(0);
                $table->unsignedInteger('jumlah_kk')->default(0);
                $table->unsignedInteger('kelompok_rentan')->default(0);
                $table->string('titik_kumpul_resmi', 160);
                $table->decimal('titik_kumpul_lat', 10, 6);
                $table->decimal('titik_kumpul_lng', 10, 6);
                $table->unsignedInteger('kapasitas_pengungsi')->default(1000);
                $table->string('gunung_referensi', 100)->index('idx_pop_volcano');
                $table->decimal('jarak_gunung_km', 7, 1)->default(0.0);
            });
        }

        if (! Schema::hasTable('citizens_registry')) {
            Schema::create('citizens_registry', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('zone_id')->index('idx_citizen_zone');
                $table->string('nama_lengkap', 120);
                $table->string('nik_masked', 24)->nullable();
                $table->string('no_wa', 25)->index('idx_citizen_wa');
                $table->string('email', 140)->nullable();
                $table->string('kategori_rentan', 30)->default('umum');
                $table->boolean('is_verified_live')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamp('created_at')->useCurrent();

                $table->index(['is_verified_live', 'is_active'], 'idx_citizen_live');
                $table->foreign('zone_id', 'fk_citizens_zone')
                    ->references('id')
                    ->on('population_zones')
                    ->onDelete('cascade');
            });
        }

        if (! Schema::hasTable('alert_dispatch_logs')) {
            Schema::create('alert_dispatch_logs', function (Blueprint $table) {
                $table->id();
                $table->string('event_ref', 120);
                $table->string('hazard_type', 40)->default('volcano');
                $table->unsignedBigInteger('citizen_id')->nullable();
                $table->unsignedInteger('zone_id')->nullable();
                $table->string('delivery_mode', 40)->default('alert_darurat')->index('idx_dispatch_mode');
                $table->string('channel', 30);
                $table->string('target_contact', 140);
                $table->text('message_preview');
                $table->string('delivery_status', 40)->default('simulated');
                $table->string('error_message', 255)->nullable();
                $table->timestamp('created_at')->useCurrent()->index('idx_dispatch_created');
            });
        }

        if (! Schema::hasTable('sar_beacons')) {
            Schema::create('sar_beacons', function (Blueprint $table) {
                $table->id();
                $table->string('beacon_uid', 80)->unique();
                $table->string('source_platform', 30)->default('android_apk');
                $table->string('user_label', 120)->default('Warga GEO-SIGAP');
                $table->string('device_info', 140)->nullable();
                $table->string('event_id', 120)->nullable();
                $table->string('event_title', 180);
                $table->string('hazard_type', 40)->default('volcano');
                $table->decimal('last_lat', 10, 7);
                $table->decimal('last_lng', 10, 7);
                $table->string('location_label', 200)->nullable();
                $table->integer('accuracy_m')->nullable();
                $table->integer('battery_pct')->nullable();
                $table->string('schedule_mode', 30)->default('standard_13m');
                $table->unsignedTinyInteger('alarm_phase')->default(1);
                $table->string('status', 30)->default('monitoring')->index('idx_sar_status');
                $table->string('notes', 255)->nullable();
                $table->dateTime('triggered_at')->index('idx_sar_triggered');
                $table->dateTime('last_heartbeat_at');
                $table->dateTime('escalated_at')->nullable();
                $table->dateTime('dismissed_at')->nullable();
            });
        }

        if (! Schema::hasTable('victim_confirmations')) {
            Schema::create('victim_confirmations', function (Blueprint $table) {
                $table->id();
                $table->string('beacon_uid', 80)->nullable();
                $table->string('reporter_name', 120);
                $table->string('phone', 30)->nullable();
                $table->string('email', 140)->nullable();
                $table->string('condition_status', 30)->default('selamat')->index('idx_vc_status');
                $table->integer('injured_count')->default(0);
                $table->integer('casualty_count')->default(0);
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->string('location_label', 200)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedTinyInteger('event_level')->default(3);
                $table->string('event_title', 180)->nullable();
                $table->string('source_platform', 30)->default('web_client');
                $table->timestamp('created_at')->useCurrent()->index('idx_vc_created');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('victim_confirmations');
        Schema::dropIfExists('sar_beacons');
        Schema::dropIfExists('alert_dispatch_logs');
        Schema::dropIfExists('citizens_registry');
        Schema::dropIfExists('population_zones');
        Schema::dropIfExists('api_cache');
    }
};
