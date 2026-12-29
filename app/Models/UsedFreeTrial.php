<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Liste des adresses ayant déjà consommé l'essai gratuit, conservée après la suppression d'un
 * compte pour éviter qu'une réinscription redonne un essai. Seule une empreinte est stockée,
 * jamais l'adresse.
 */
class UsedFreeTrial extends Model
{
    protected $fillable = ['email_hash'];

    /**
     * Empreinte HMAC de l'adresse normalisée. La clé est APP_KEY : la changer rend la liste
     * inopérante.
     */
    public static function hashEmail(string $email): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($email)), (string) config('app.key'));
    }

    public static function remember(string $email): void
    {
        static::firstOrCreate(['email_hash' => static::hashEmail($email)]);
    }

    public static function contains(string $email): bool
    {
        return static::where('email_hash', static::hashEmail($email))->exists();
    }
}
