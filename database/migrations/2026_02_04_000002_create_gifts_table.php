<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('gifts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('gift_person_id')->constrained('gift_people')->cascadeOnDelete();

            $table->enum('direction', ['received', 'given']); // terima / beri
            $table->enum('gift_type', ['cash', 'item', 'service'])->default('item');

            // semua pelengkap nullable
            $table->date('gift_date')->nullable();       // tanggal terima/beri
            $table->string('event')->nullable();         // acara: ultahku, ultah dia, syukuran, dll
            $table->text('note')->nullable();            // catatan bebas
            $table->unsignedBigInteger('estimated_value')->nullable(); // opsional

            // link balasan: gift (given) menunjuk gift (received) yang dibalas
            $table->foreignId('related_gift_id')->nullable()->constrained('gifts')->nullOnDelete();

            $table->timestamps();

            $table->index(['user_id', 'direction']);
            $table->index(['gift_person_id', 'direction']);
            $table->index(['related_gift_id']);
            $table->index(['gift_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gifts');
    }
};
