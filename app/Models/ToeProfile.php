<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ToeProfile extends Model
{
    protected $fillable = ['project_id', 'toe_name', 'toe_version', 'developer_name', 'scope', 'contact_email', 'contact_person', 'revision'];
}
