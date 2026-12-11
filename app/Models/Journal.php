<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'action', 'details', 'ip'])]
class Journal extends Model
{
    protected $table = 'journaux';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function enregistrer(string $action, ?string $details = null, ?int $userId = null, ?string $ip = null): self
    {
        return self::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'details' => $details,
            'ip' => $ip ?? request()?->ip(),
        ]);
    }
}
