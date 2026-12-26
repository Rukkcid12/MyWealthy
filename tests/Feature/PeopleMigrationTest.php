<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PeopleMigrationTest extends TestCase
{
    public function test_legacy_contacts_and_transactions_move_to_one_master(): void
    {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
        ]);
        DB::purge('sqlite');

        foreach (['debiturs', 'crediturs'] as $source) {
            Schema::create($source, function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->string('relation')->nullable();
                $table->string('notes')->nullable();
                $table->timestamps();
            });
        }
        Schema::create('gift_people', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('name');
            $table->string('relationship')->nullable();
            $table->timestamps();
        });
        Schema::create('payables', function (Blueprint $table) {
            $table->id();
            $table->string('creditor_party_id');
        });
        Schema::create('receivables', function (Blueprint $table) {
            $table->id();
            $table->string('debtor_party_id');
        });
        Schema::create('gifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gift_person_id')->constrained('gift_people')->cascadeOnDelete();
            $table->string('direction');
            $table->index(['gift_person_id', 'direction']);
        });

        DB::table('debiturs')->insert(['id' => 1, 'name' => 'Sari', 'phone' => '0812345']);
        DB::table('crediturs')->insert(['id' => 1, 'name' => 'Sari', 'phone' => '0812345']);
        DB::table('gift_people')->insert(['id' => 1, 'user_id' => 1, 'name' => 'Sari', 'relationship' => 'Teman']);
        DB::table('payables')->insert(['id' => 1, 'creditor_party_id' => '1']);
        DB::table('receivables')->insert(['id' => 1, 'debtor_party_id' => '1']);
        DB::table('gifts')->insert(['id' => 1, 'gift_person_id' => 1, 'direction' => 'received']);

        $migration = require database_path('migrations/2026_12_24_000001_unify_people_master.php');
        $migration->up();

        $this->assertSame(2, DB::table('people')->count());
        $debtPerson = DB::table('payables')->value('person_id');
        $this->assertSame($debtPerson, DB::table('receivables')->value('person_id'));
        $this->assertNotEquals($debtPerson, DB::table('gifts')->value('person_id'));
        $this->assertFalse(Schema::hasTable('debiturs'));
        $this->assertFalse(Schema::hasTable('crediturs'));
        $this->assertFalse(Schema::hasTable('gift_people'));
    }
}
