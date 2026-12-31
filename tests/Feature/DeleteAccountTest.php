<?php

namespace Tests\Feature;

use App\Models\PaymentOrder;
use App\Models\UsedFreeTrial;
use App\Models\User;
use Tests\Concerns\PreparesAccounts;
use Carbon\Carbon;
use Tests\TestCase;

class DeleteAccountTest extends TestCase
{
    use PreparesAccounts;

    private function deleteAccount(string $password = self::PASSWORD)
    {
        return $this->postJson('/api/user/delete-account', [
            'email' => self::EMAIL,
            'password' => $password,
        ]);
    }

    public function test_le_compte_et_ses_jetons_sont_supprimes(): void
    {
        $user = $this->createUser();
        $user->createToken('mobile');

        $this->deleteAccount()->assertOk()->assertJson(['success' => true]);

        $this->assertSame(0, User::count());
        $this->assertSame(0, DB::table('personal_access_tokens')->count());
    }

    public function test_un_mauvais_mot_de_passe_ne_supprime_rien(): void
    {
        $this->createUser();

        $this->deleteAccount('mauvais')->assertStatus(400);

        $this->assertSame(1, User::count());
    }

    public function test_un_compte_inconnu_donne_le_meme_message(): void
    {
        $this->deleteAccount()
            ->assertStatus(400)
            ->assertJson(['error' => 'Utilisateur ou mot de passe incorrect']);
    }

    public function test_les_paiements_sont_conserves_et_les_commandes_non_payees_supprimees(): void
    {
        $this->createUser();
        $this->order('created');
        $this->order('captured');
        $this->order('consumed');

        $this->deleteAccount()->assertOk();

        $this->assertEqualsCanonicalizing(['captured', 'consumed'], PaymentOrder::pluck('status')->all());
    }

    public function test_un_essai_utilise_est_memorise_sans_l_adresse(): void
    {
        $this->createUser(['FREE_TRIAL_USED_AT' => Carbon::now()]);

        $this->deleteAccount()->assertOk();

        $this->assertTrue(UsedFreeTrial::contains(' TEST@femsante.fr '));
        $this->assertStringNotContainsString('femsante', UsedFreeTrial::first()->email_hash);
    }

    public function test_sans_essai_utilise_rien_n_est_memorise(): void
    {
        $this->createUser();

        $this->deleteAccount()->assertOk();

        $this->assertSame(0, UsedFreeTrial::count());
    }

    public function test_recreer_le_compte_ne_redonne_pas_d_essai(): void
    {
        $this->createUser(['FREE_TRIAL_USED_AT' => Carbon::now()]);
        $this->deleteAccount()->assertOk();
        $this->createUser();

        $this->postJson('/api/user/free-trial', ['email' => self::EMAIL, 'password' => self::PASSWORD])
            ->assertStatus(400)
            ->assertJson(['success' => false]);
    }

    public function test_check_email_signale_un_essai_deja_utilise(): void
    {
        $this->postJson('/api/user/check-email', ['email' => self::EMAIL])
            ->assertOk()
            ->assertJson(['trialAvailable' => true]);

        UsedFreeTrial::remember(self::EMAIL);

        $this->postJson('/api/user/check-email', ['email' => self::EMAIL])
            ->assertOk()
            ->assertJson(['trialAvailable' => false]);
    }

    public function test_les_tentatives_sont_limitees(): void
    {
        $this->createUser();

        for ($i = 0; $i < 5; $i++) {
            $this->deleteAccount('mauvais')->assertStatus(400);
        }

        $this->deleteAccount('mauvais')->assertStatus(429);
    }
}
