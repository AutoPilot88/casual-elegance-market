<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Editable text page of the shop (e.g. "agreement"). Body is HTML from the admin rich editor. */
class Page extends Model
{
    public const AGREEMENT = 'agreement';

    protected $fillable = ['slug', 'title', 'body'];
}
