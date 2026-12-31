<?php

namespace App\Services\User;

use App\Http\Request\User\DeleteAccountRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Suppression définitive d'un compte demandée depuis l'application (exigence App Store /
 * Google Play et droit à l'effacement). Ce qui est effacé est défini par [AccountEraser].
 */
class DeleteAccountService
{
    public function __construct(private readonly AccountEraser $eraser)
    {
    }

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
            $this->eraser->erase($user);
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
