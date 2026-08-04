<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Region extends Model
{
    protected $fillable = ['country_id', 'name', 'code'];

    public function countryId(): int
    {
        return (int) $this->country_id;
    }

    /**
     * Country is identified by internal config ID; no FK to keep config/API flexibility.
     */
    public function getCountryId(): int
    {
        return $this->countryId();
    }
}
