<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class ClinicSearch
{
    private static function replacements(): array
    {
        $map = ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ي', 'ـ' => ''];
        foreach (preg_split('//u', 'ًٌٍَُِّْٰ', -1, PREG_SPLIT_NO_EMPTY) as $mark) {
            $map[$mark] = '';
        }

        return $map;
    }

    public static function apply(Builder $query, string $search, bool $includeDoctors = false, bool $includeOwner = false): void
    {
        $search = strtr($search, self::replacements());
        foreach (preg_split('/\s+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $query->where(function (Builder $match) use ($word, $includeDoctors, $includeOwner) {
                self::fields($match, ['name', 'name_en', 'address', 'address_en', 'info', 'info_ar'], $word);
                self::specialties($match, $word);
                if ($includeDoctors) {
                    $match->orWhereHas('doctors', function (Builder $doctor) use ($word) {
                        $doctor->where('status', 1)->where(function (Builder $details) use ($word) {
                            self::fields($details, ['name', 'name_en', 'info', 'info_ar'], $word);
                            self::specialties($details, $word);
                        });
                    });
                }
                if ($includeOwner) {
                    $match->orWhereHas('owner', function (Builder $owner) use ($word) {
                        $owner->where(function (Builder $names) use ($word) {
                            self::fields($names, ['name', 'name_en'], $word);
                        });
                    });
                }
            });
        }
    }

    private static function specialties(Builder $query, string $word): void
    {
        foreach (['specialties.specialties', 'sub_specialties.specialties'] as $relation) {
            $query->orWhereHas($relation, function (Builder $specialty) use ($word) {
                $specialty->where('status', 1)->where(function (Builder $names) use ($word) {
                    self::fields($names, ['name_ar', 'name_en'], $word);
                });
            });
        }
    }

    private static function fields(Builder $query, array $columns, string $word): void
    {
        $grammar = $query->getQuery()->getGrammar();
        // Use an explicit escape character so literal % and _ cannot widen the search.
        $pattern = '%'.strtr($word, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
        foreach ($columns as $column) {
            $sql = $grammar->wrap($query->getModel()->qualifyColumn($column));
            $bindings = [];
            foreach (self::replacements() as $from => $to) {
                $sql = "REPLACE({$sql}, ?, ?)";
                array_push($bindings, $from, $to);
            }
            $query->orWhereRaw("LOWER({$sql}) LIKE LOWER(?) ESCAPE '!'", array_merge($bindings, [$pattern]));
        }
    }
}
