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
}
