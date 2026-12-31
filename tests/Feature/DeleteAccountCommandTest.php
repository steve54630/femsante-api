<?php

namespace Tests\Feature;

use App\Models\PaymentOrder;
use App\Models\UsedFreeTrial;
use App\Models\User;
use Carbon\Carbon;
use Tests\Concerns\PreparesAccounts;
use Tests\TestCase;

class DeleteAccountCommandTest extends TestCase
{
    use PreparesAccounts;

    private const QUESTION = 'Supprimer définitivement ce compte ?';

    public function test_la_commande_supprime_le_compte_apres_confirmation(): void
    {
        $this->createUser();

        $this->artisan('account:delete', ['email' => self::EMAIL])
            ->expectsConfirmation(self::QUESTION, 'yes')
            ->assertSuccessful();

        $this->assertSame(0, User::count());
    }

    public function test_un_refus_ne_supprime_rien(): void
    {
        $this->createUser(['FREE_TRIAL_USED_AT' => Carbon::now()]);
        $this->order('created');

        $this->artisan('account:delete', ['email' => self::EMAIL])
            ->expectsConfirmation(self::QUESTION, 'no')
            ->assertSuccessful();

        $this->assertSame(1, User::count());
        $this->assertSame(1, PaymentOrder::count());
        $this->assertSame(0, UsedFreeTrial::count());
    }

    public function test_une_adresse_inconnue_est_signalee(): void
    {
        $this->artisan('account:delete', ['email' => 'personne@femsante.fr'])
            ->assertFailed();
    }

    public function test_les_paiements_sont_conserves_et_l_essai_memorise(): void
    {
        $this->createUser(['FREE_TRIAL_USED_AT' => Carbon::now()]);
        foreach (['created', 'expired', 'cancelled', 'captured', 'consumed'] as $status) {
            $this->order($status);
        }

        $this->artisan('account:delete', ['email' => self::EMAIL])
            ->expectsConfirmation(self::QUESTION, 'yes')
            ->assertSuccessful();

        $this->assertEqualsCanonicalizing(['captured', 'consumed'], PaymentOrder::pluck('status')->all());
        $this->assertTrue(UsedFreeTrial::contains(self::EMAIL));
    }
}
