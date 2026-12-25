<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A store search the rank tracker checks every day, in one country. */
class StoreRankKeyword extends Model
{
    /** Countries the card offers, in the order it shows them. */
    public const COUNTRIES = ['us', 'gb', 'ca', 'au', 'in'];

    /**
     * Every keyword is two slow store lookups (about 10 seconds) and two of the
     * 500 rows a day's post may hold, so the list has a ceiling.
     */
    public const MAX = 150;

    protected $fillable = ['country', 'keyword', 'in_average'];

    protected $casts = ['in_average' => 'boolean'];
}
