<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\{Builder,Model,Scope};
use Illuminate\Support\Facades\Auth;

class TenantScope implements Scope {
    public function apply(Builder $builder, Model $model) {
        if ($user = Auth::user()) {
            $builder->where($model->getTable().'.company_id', $user->company_id);
        }
    }
}
