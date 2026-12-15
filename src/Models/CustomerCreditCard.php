<?php

namespace Amplify\System\Backend\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerCreditCard extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $hidden = [
        'number',
        'cvc',
        'number_hash',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $card): void {
            $card->cvc = '';
            $digits = preg_replace('/\D/', '', (string) $card->number) ?? '';

            if ($digits === '') {
                $card->number = '';

                return;
            }

            if (strlen($digits) >= 12 && strlen($digits) <= 19) {
                $card->last_four = substr($digits, -4);
                $card->number_hash = hash_hmac('sha256', $digits, (string) config('app.key'));
            }

            $card->number = '';
        });
    }
}
