<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'slug', 'status', 'created_by', 'standard_id', 'eal_package_id', 'st_form_version_id'];


    public function usesEal1Package(): bool
    {
        return $this->st_form_version_id && \Illuminate\Support\Facades\DB::table('st_form_versions')->where('id',$this->st_form_version_id)->value('eal')==='EAL1';
    }

    public function members()
    {
        return $this->belongsToMany(User::class, 'project_members')->withPivot('role_id')->withTimestamps();
    }

    public function profile()
    {
        return $this->hasOne(ToeProfile::class);
    }
}
