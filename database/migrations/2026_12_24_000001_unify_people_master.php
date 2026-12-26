<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->string('name', 191);
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->string('relation')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index('name');
            $table->index('phone');
            $table->index('email');
        });

        foreach (['payables', 'receivables', 'gifts'] as $tableName) {
            Schema::table($tableName, fn (Blueprint $table) => $table->unsignedBigInteger('person_id')->nullable());
        }

        $maps = ['debiturs' => [], 'crediturs' => [], 'gift_people' => []];
        $emails = [];
        $phones = [];
        foreach (['debiturs', 'crediturs', 'gift_people'] as $source) {
            foreach (DB::table($source)->orderBy('id')->cursor() as $row) {
                $email = strtolower(trim((string) ($row->email ?? '')));
                $phone = preg_replace('/\D+/', '', (string) ($row->phone ?? ''));
                $personId = ($email !== '' ? ($emails[$email] ?? null) : null)
                    ?? ($phone !== '' ? ($phones[$phone] ?? null) : null);
                $values = [
                    'name' => trim((string) $row->name),
                    'phone' => $row->phone ?? null,
                    'email' => $row->email ?? null,
                    'relation' => $row->relation ?? $row->relationship ?? null,
                    'notes' => $row->notes ?? null,
                ];
                if ($personId === null) {
                    $personId = DB::table('people')->insertGetId($values + [
                        'created_at' => $row->created_at ?? now(),
                        'updated_at' => $row->updated_at ?? now(),
                    ]);
                } else {
                    $current = DB::table('people')->where('id', $personId)->first();
                    $fill = [];
                    foreach (['phone', 'email', 'relation', 'notes'] as $field) {
                        if (blank($current->{$field}) && filled($values[$field])) {
                            $fill[$field] = $values[$field];
                        }
                    }
                    if ($fill) {
                        DB::table('people')->where('id', $personId)->update($fill + ['updated_at' => now()]);
                    }
                }
                $maps[$source][(string) $row->id] = $personId;
                if ($email !== '') {
                    $emails[$email] = $personId;
                }
                if ($phone !== '') {
                    $phones[$phone] = $personId;
                }
            }
        }

        foreach ([['payables', 'crediturs', 'creditor_party_id'], ['receivables', 'debiturs', 'debtor_party_id'], ['gifts', 'gift_people', 'gift_person_id']] as [$tableName, $source, $oldField]) {
            DB::table($tableName)->orderBy('id')->chunkById(500, function ($rows) use (&$maps, $tableName, $source, $oldField) {
                foreach ($rows as $row) {
                    $oldId = (string) $row->{$oldField};
                    if (! isset($maps[$source][$oldId])) {
                        $maps[$source][$oldId] = DB::table('people')->insertGetId([
                            'name' => "Kontak lama {$source} #{$oldId}",
                            'created_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                    DB::table($tableName)->where('id', $row->id)->update(['person_id' => $maps[$source][$oldId]]);
                }
            });
        }

        Schema::table('gifts', function (Blueprint $table) {
            $table->dropForeign(['gift_person_id']);
            $table->dropIndex(['gift_person_id', 'direction']);
        });
        Schema::table('gifts', fn (Blueprint $table) => $table->dropColumn('gift_person_id'));
        Schema::table('payables', fn (Blueprint $table) => $table->dropColumn('creditor_party_id'));
        Schema::table('receivables', fn (Blueprint $table) => $table->dropColumn('debtor_party_id'));
        foreach (['payables', 'receivables', 'gifts'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->unsignedBigInteger('person_id')->nullable(false)->change();
                $table->foreign('person_id')->references('id')->on('people')->restrictOnDelete();
            });
        }
        Schema::table('gifts', fn (Blueprint $table) => $table->index(['person_id', 'direction']));

        Schema::drop('gift_people');
        Schema::drop('debiturs');
        Schema::drop('crediturs');
    }

    public function down(): void
    {
        throw new RuntimeException('Migrasi kontak gabungan tidak dapat dibalik tanpa memisahkan ulang identitas kontak. Pulihkan dari backup jika diperlukan.');
    }
};
