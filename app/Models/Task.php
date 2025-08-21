<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model {
    protected $fillable = ['company_id','user_id','title','description','status','priority','due_date'];
    protected static function booted(){
        static::addGlobalScope(new \App\Models\Scopes\TenantScope());
        static::creating(function($task){
            $task->company_id = auth()->user()->company_id;
            $task->user_id = auth()->id();
        });
    }
    public function company(){ return $this->belongsTo(Company::class); }
    public function user(){ return $this->belongsTo(User::class); }
}