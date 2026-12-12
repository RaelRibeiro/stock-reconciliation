<?php
declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->char('fingerprint', 64);
        });
        Schema::create('counts', function (Blueprint $table) {
            $table->string('batch_id', 64);
            $table->foreign('batch_id')->references('id')->on('batches')->cascadeOnDelete();
            $table->string('sku', 64);
            $table->unsignedInteger('expected');
            $table->unsignedInteger('counted');
            $table->integer('difference');
            $table->primary(['batch_id', 'sku']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('counts');
        Schema::dropIfExists('batches');
    }
};
