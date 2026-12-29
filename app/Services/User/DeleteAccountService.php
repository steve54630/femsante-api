<?php

namespace App\Services\User;

use App\Http\Request\User\DeleteAccountRequest;
use App\Models\PaymentOrder;
use App\Models\UsedFreeTrial;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Suppression définitive d'un compte (exigence App Store / Google Play et droit à
 * l'effacement).
 *
 * Supprimés : le compte, ses jetons et les commandes jamais payées.
 * Conservés : les paiements capturés ou consommés (obligations comptables) et, si l'essai
 * gratuit a été utilisé, une empreinte de l'adresse (lutte contre les abus).
 */
class DeleteAccountService
{
    public function __invoke(DeleteAccountRequest $request): array
    {
        $email = $request->input('email');
        $password = $request->input('password');

        $user = User::where('EMAIL', $email)->first();

        // Même message dans les deux cas : ne pas révéler si une adresse a un compte.
        if (!$user || !Hash::check($password, $user->PASSWORD)) {
            return [
                'success' => false,
                'error' => 'Utilisateur ou mot de passe incorrect',
                'http_code' => 400,
            ];
        }

        try {
            DB::transaction(function () use ($user) {
                if ($user->FREE_TRIAL_USED_AT !== null) {
                    UsedFreeTrial::remember($user->EMAIL);
                }

                PaymentOrder::where('email', $user->EMAIL)
                    ->where('status', 'created')
                    ->delete();

                $user->tokens()->delete();
                $user->delete();
            });
        } catch (\Exception $e) {
            Log::error('Suppression de compte impossible', ['exception' => $e->getMessage()]);

            return [
                'success' => false,
                'error' => 'Erreur système : Veuillez contacter le développeur',
                'http_code' => 500,
            ];
        }

        return [
            'success' => true,
            'http_code' => 200,
        ];
    }
}
