<?php

namespace Tests\Concerns;

use App\Models\PaymentOrder;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Base de test et jeux de données communs aux tests de suppression de compte. */
trait PreparesAccounts
{
    private const EMAIL = 'test@femsante.fr';
    private const PASSWORD = 'secret-de-test';

    protected function setUp(): void
    {
        parent::setUp();

        // Garde-fou : ce test crée et remplit des tables, il ne doit viser que SQLite en mémoire.
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());

        // La table USERS est antérieure aux migrations Laravel : on la recrée ici.
        Schema::create('USERS', function (Blueprint $table) {
            $table->increments('ID');
            $table->string('NAME')->nullable();
            $table->string('EMAIL')->unique();
            $table->string('PASSWORD');
            $table->date('VALID_DATE')->nullable();
            $table->boolean('LIFETIME_PURCHASED')->default(false);
            $table->dateTime('FREE_TRIAL_USED_AT')->nullable();
            $table->string('QUEST_ANSWER')->nullable();
            $table->integer('QUEST_ID')->nullable();
        });

        foreach ([
            '2026_09_03_142343_create_personal_access_tokens_table',
            '2026_09_04_000000_create_payment_orders_table',
            '2026_12_29_000000_create_used_free_trials_table',
        ] as $migration) {
            (require database_path("migrations/{$migration}.php"))->up();
        }
    }

    private function createUser(array $attributes = []): User
    {
        return User::create(array_merge([
            'NAME' => 'Test',
            'EMAIL' => self::EMAIL,
            'PASSWORD' => self::PASSWORD,
        ], $attributes));
    }

    private function order(string $status): PaymentOrder
    {
        return PaymentOrder::create([
            'order_id' => "order-{$status}",
            'email' => self::EMAIL,
            'days' => '30',
            'price' => 5,
            'status' => $status,
        ]);
    }
}
