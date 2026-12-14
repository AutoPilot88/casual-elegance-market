<?php

namespace App\Models;

use App\Enums\ContactType;
use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    protected $fillable = ['type', 'label', 'value', 'url', 'sort', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'type' => ContactType::class];

    public function getLinkAttribute(): ?string
    {
        return $this->url ?: $this->type->defaultUrl($this->value);
    }
}
