<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SitePageCopy extends Model
{
    protected $fillable = ['page_key', 'headline', 'intro', 'body', 'seo_title', 'seo_description', 'updated_by'];
}
