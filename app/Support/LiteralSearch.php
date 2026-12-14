<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class LiteralSearch
{
    public static function contains(Builder $query, string $column, string $term, string $boolean = 'and'): Builder
    {
        $column = $query->getQuery()->getGrammar()->wrap($column);
        $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        return $query->whereRaw("$column LIKE ? ESCAPE '!'", [$pattern], $boolean);
    }
}
