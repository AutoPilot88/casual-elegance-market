<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Editable text page of the shop ("agreement", "privacy"). Body is HTML from the admin rich editor. */
class Page extends Model
{
    public const AGREEMENT = 'agreement';

    public const PRIVACY = 'privacy';

    protected $fillable = ['slug', 'title', 'body'];
}
