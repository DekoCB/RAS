<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/** Las listas de personas salen de la A a la Z por apellidos, salvo que la consulta pida otro orden. */
class OrdenApellidosScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $q = $builder->getQuery();
        if ($q->orders || $q->unionOrders || $q->groups || $q->aggregate || $q->distinct || $q->havings || $q->unions) {
            return;
        }
        $t = $model->getTable();
        $builder->orderBy("{$t}.apellidos")->orderBy("{$t}.nombres");
    }
}
