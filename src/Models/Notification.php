<?php

namespace Amplify\System\Backend\Models;

use Backpack\CRUD\app\Models\Traits\CrudTrait;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Notification extends Model implements Auditable
{
    use CrudTrait;
    use \OwenIt\Auditing\Auditable;

    public $timestamps = true;

    protected $primaryKey = 'id';

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'data',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // protected $casts = ['data' => 'array'];

    public function getDisplayNameAttribute()
    {
        return $this->id;
    }

    public function getDataAttribute()
    {
        return json_decode($this->attributes['data']);
    }

    public function dismissAllButton($crud)
    {
        if (backpack_user()->unreadNotifications()->count()) {
            return $this->notificationPostButton(
                route('crud.notification.dismissall'),
                'btn btn-default ladda-button',
                'Dismiss All'
            );
        }
    }

    public function dismissButton($crud)
    {
        if ($this->read_at) {
            return '';
        }

        return $this->notificationPostButton(
            route('crud.notification.dismiss', ['notification_id' => $this->id]),
            'btn btn-xs btn-default ladda-button',
            'Dismiss'
        );
    }

    private function notificationPostButton(string $url, string $class, string $label): string
    {
        return '<form method="POST" action="'.e($url).'" class="d-inline">'
            .'<input type="hidden" name="_token" value="'.e(csrf_token()).'">'
            .'<button type="submit" class="'.e($class).'">'.e($label).'</button>'
            .'</form>';
    }

    public function actionButton()
    {
        $str = '';
        if (! empty($this->data->action)) {
            $str = '<a href="'.$this->data->action->url.'" class="btn btn-primary">'.ucfirst($this->data->action->title).'</a>';
        } elseif ($this->data->action_href ?? false) {
            $str = '<a href="'.$this->data->action_href.'" class="btn btn-primary">'.ucfirst($this->data->action_text).'</a>';
        }

        return $str;
    }
}
