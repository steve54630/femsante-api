<?php

namespace App\Services\User;

use App\Models\UsedFreeTrial;
use App\Models\User;

class CheckEmailService
{
    public function __invoke(string $email): array
    {
        if (empty($email)) {
            return [
                'success' => false,
                'error' => 'Erreur système : Veuillez contacter le développeur',
                'http_code' => 400,
            ];
        }

        $exists = User::where('EMAIL', $email)->exists();

        if ($exists) {
            return [
                'success' => false,
                'error' => 'Cet e-mail n\'est pas disponible',
                'http_code' => 409,
            ];
        }

        return [
            'success' => true,
            // Permet à l'appli de ne pas proposer un essai qui serait refusé après la
            // création du compte.
            'trialAvailable' => !UsedFreeTrial::contains($email),
            'http_code' => 200,
        ];
    }
}
