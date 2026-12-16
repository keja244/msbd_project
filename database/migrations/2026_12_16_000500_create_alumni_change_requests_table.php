<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('alumni_change_requests')) {
            Schema::create('alumni_change_requests', function (Blueprint $table) {
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_0900_ai_ci';
                $table->engine = 'InnoDB';

                $table->id();
                $table->integer('alumni_id');
                $table->string('nis', 30)->nullable();
                $table->string('nama_alumni', 100);
                $table->json('data_lama');
                $table->json('data_baru');
                $table->text('alasan');
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->integer('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('catatan_admin')->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at'], 'idx_alumni_req_status_created');
                $table->foreign('alumni_id', 'fk_alumni_req_alumni')
                    ->references('alumni_id')
                    ->on('alumni')
                    ->onDelete('cascade');
                $table->foreign('reviewed_by', 'fk_alumni_req_reviewer')
                    ->references('user_id')
                    ->on('users')
                    ->onDelete('set null');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('alumni_change_requests');
    }
};
