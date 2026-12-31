<?php

namespace App\Console\Commands;

use App\Models\PaymentOrder;
use App\Models\User;
use App\Services\User\AccountEraser;
use Illuminate\Console\Command;

class DeleteAccount extends Command
{
    protected $signature = 'account:delete {email : Adresse du compte à supprimer}';

    protected $description = 'Supprime un compte à la demande de la personne (e-mail envoyé depuis l’adresse du compte). Demande une confirmation.';

    public function handle(AccountEraser $eraser): int
    {
        $email = trim((string) $this->argument('email'));
        $user = User::where('EMAIL', $email)->first();

        if (!$user) {
            $this->error("Aucun compte avec l'adresse $email.");

            return self::FAILURE;
        }

        $paidOrders = PaymentOrder::where('email', $user->EMAIL)
            ->whereIn('status', AccountEraser::PAID_STATUSES)
            ->count();

        $this->table(['Compte', ''], [
            ['Prénom', $user->NAME],
            ['Adresse', $user->EMAIL],
            ['Accès', $this->access($user)],
            ['Essai gratuit utilisé', $user->FREE_TRIAL_USED_AT !== null ? 'oui (empreinte conservée)' : 'non'],
            ['Paiements conservés', (string) $paidOrders],
        ]);

        if ($user->hasAccess()) {
            $this->warn('Ce compte a un accès en cours : il sera perdu.');
        }

        if (!$this->confirm('Supprimer définitivement ce compte ?', false)) {
            $this->info('Rien n’a été supprimé.');

            return self::SUCCESS;
        }

        $eraser->erase($user);
        $this->info('Compte supprimé.');

        return self::SUCCESS;
    }

    private function access(User $user): string
    {
        if ($user->LIFETIME_PURCHASED) {
            return 'à vie';
        }

        return $user->hasAccess() ? 'jusqu’au ' . $user->VALID_DATE->format('d/m/Y') : 'aucun';
    }
}
