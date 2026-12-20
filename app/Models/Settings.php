<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Settings extends Model
{
    protected $fillable=['short_des','description','photo','address','phone','email','logo','show_powered_by','listen_button_enabled','nepvox_api_key','nepvox_voice_id'];

    protected $hidden=['nepvox_api_key'];

    protected $casts=[
        'show_powered_by'=>'boolean',
        'listen_button_enabled'=>'boolean',
        // stored encrypted with APP_KEY
        'nepvox_api_key'=>'encrypted',
    ];

    /**
     * The "Listen to this product" button shows only when the shop owner
     * turned it on and added their own Nepvox API key.
     */
    public function listenButtonActive(): bool
    {
        return $this->listen_button_enabled && filled($this->nepvox_api_key);
    }

    public static function current(): ?self
    {
        return static::first();
    }
}
