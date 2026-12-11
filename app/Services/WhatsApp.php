<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsApp
{
    public static function envoyer(User $user, string $message): bool
    {
        if (! $user->whatsapp || ! $user->telephone) {
            return false;
        }
        if (! config('services.whatsapp.url')) {
            Log::info("WhatsApp simulé (utilisateur #{$user->id}) : {$message}");

            return true;
        }
        try {
            return Http::timeout(10)->withToken(config('services.whatsapp.token'))
                ->post(config('services.whatsapp.url'), ['to' => $user->telephone, 'message' => $message])->successful();
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }
}
