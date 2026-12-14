<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyimpan draf jawaban responden sementara (ala Google Form)
     * terikat ke survei_id dan identitas responden hingga submit final.
     */
    public function up(): void
    {
        if (Schema::hasTable('survei_draf')) {
            return;
        }

        Schema::create('survei_draf', function (Blueprint $table) {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_0900_ai_ci';
            $table->engine = 'InnoDB';

            $table->bigIncrements('draf_id');
            $table->integer('survei_id');
            $table->string('identitas_kunci', 120);
            $table->json('payload');
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->timestamp('updated_at')->nullable()->useCurrent()->useCurrentOnUpdate();

            $table->unique(['survei_id', 'identitas_kunci'], 'uq_survei_draf_identitas');
            $table->foreign('survei_id', 'fk_survei_draf_survei')
                ->references('survei_id')
                ->on('survei')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survei_draf');
    }
};
