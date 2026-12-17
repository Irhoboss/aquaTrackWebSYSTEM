<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = ['author', 'body', 'kind'];

    /** Mensaheng galing sa device flow at ipinapakita sa chat bilang alert. */
    public static function alert(string $text): self
    {
        return static::create(['author' => 'AquaTrack', 'body' => $text, 'kind' => 'alert']);
    }
}
