<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('target_responden', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_0900_ai_ci';
            $table->engine = 'InnoDB';

            $table->integer('target_responden_id', true);
            $table->string('kode', 50)->unique('uq_target_responden_kode');
            $table->string('nama', 100);
            $table->timestamps();
        });

        Schema::create('pertanyaan_target_responden', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_0900_ai_ci';
            $table->engine = 'InnoDB';

            $table->integer('pertanyaan_id');
            $table->integer('target_responden_id');

            $table->unique(
                ['pertanyaan_id', 'target_responden_id'],
                'uq_pertanyaan_target_responden'
            );
            $table->index('target_responden_id', 'idx_ptr_target_responden');

            $table->foreign('pertanyaan_id', 'fk_ptr_pertanyaan')
                ->references('pertanyaan_id')
                ->on('pertanyaan')
                ->onDelete('cascade');
            $table->foreign('target_responden_id', 'fk_ptr_target_responden')
                ->references('target_responden_id')
                ->on('target_responden')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pertanyaan_target_responden');
        Schema::dropIfExists('target_responden');
    }
};
