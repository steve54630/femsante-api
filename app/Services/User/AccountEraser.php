<?php

namespace App\Services\User;

use App\Models\PaymentOrder;
use App\Models\UsedFreeTrial;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Efface un compte. Utilisé par l'application (après vérification du mot de passe) et par la
 * commande `account:delete` (demande reçue par e-mail) : les deux effacent donc la même chose.
 *
 * Supprimés : le compte, ses jetons et les commandes jamais payées (créées, expirées, annulées).
 * Conservés : les paiements capturés ou consommés (obligations comptables) et, si l'essai
 * gratuit a été utilisé, une empreinte de l'adresse (lutte contre les abus).
 */
class AccountEraser
{
    /** Statuts d'une commande réellement payée. */
    public const PAID_STATUSES = ['captured', 'consumed'];

    public function erase(User $user): void
    {
        DB::transaction(function () use ($user) {
            if ($user->FREE_TRIAL_USED_AT !== null) {
                UsedFreeTrial::remember($user->EMAIL);
            }

            PaymentOrder::where('email', $user->EMAIL)
                ->whereNotIn('status', self::PAID_STATUSES)
                ->delete();

            $user->tokens()->delete();
            $user->delete();
        });
    }
}
