<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ocr_jobs', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 30);                                // odometer | receipt
            $t->string('origin', 30)->default('cloud');            // local | cloud
            $t->unsignedBigInteger('user_id')->nullable();
            $t->unsignedBigInteger('vehicle_id')->nullable();
            $t->json('context')->nullable();                       // mis. last_km kendaraan
            $t->string('disk', 20)->default('local');
            $t->string('image_path')->nullable();                  // dihapus setelah selesai
            $t->string('status', 15)->default('pending');          // pending|processing|done|failed
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('lease_until')->nullable();
            $t->json('result')->nullable();                        // saran OCR (bukan nilai final)
            $t->decimal('score', 5, 4)->nullable();
            $t->text('error')->nullable();
            $t->timestamps();

            $t->index(['origin', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ocr_jobs');
    }
};
