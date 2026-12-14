<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Support\Str;

class ActivityLogPresenter
{
    public static function moduleLabel(?string $module): string
    {
        $module = (string) $module;
        $key = 'activity_logs.modules.'.$module;
        $label = __($key);

        if ($label !== $key) {
            return $label;
        }

        return $module !== ''
            ? ucfirst(str_replace('_', ' ', $module))
            : __('activity_logs.unknown_module');
    }

    public static function verbLabel(?string $verb): string
    {
        $verb = (string) $verb;
        $key = 'activity_logs.verbs.'.$verb;
        $label = __($key);

        return $label !== $key ? $label : ucfirst(str_replace('_', ' ', $verb));
    }

    /**
     * Verb options for filters (value => translated label).
     */
    public static function actionFilterOptions(): array
    {
        $verbs = array_keys(trans('activity_logs.verbs'));
        if (! is_array($verbs) || $verbs === []) {
            $verbs = [
                'created', 'updated', 'deleted', 'cancelled', 'completed',
                'refunded', 'dispensed', 'status_changed', 'mutated',
                'login', 'logout', 'login_failed',
            ];
        }

        $options = [];
        foreach ($verbs as $verb) {
            $options[$verb] = self::verbLabel($verb);
        }

        return $options;
    }

    public static function descriptionFor(string $action, string $module, array $properties = []): string
    {
        $verb = self::verbFromAction($action);
        $moduleLabel = self::moduleLabel($module);
        $name = self::subjectName($properties);

        $namedKey = 'activity_logs.descriptions.'.$verb.'_named';
        $plainKey = 'activity_logs.descriptions.'.$verb;

        if ($name !== null && $name !== '') {
            $named = __($namedKey, ['module' => $moduleLabel, 'name' => $name]);
            if ($named !== $namedKey) {
                return $named;
            }
        }

        $plain = __($plainKey, ['module' => $moduleLabel, 'name' => $name]);
        if ($plain !== $plainKey) {
            return $plain;
        }

        return trim($moduleLabel.' — '.self::verbLabel($verb));
    }

    public static function description(ActivityLog $log): string
    {
        return self::descriptionFor(
            (string) $log->action,
            (string) $log->module,
            is_array($log->properties) ? $log->properties : []
        );
    }

    public static function verbFromAction(string $action): string
    {
        $parts = explode('.', $action);

        return (string) end($parts);
    }

    public static function fieldLabel(string $key): string
    {
        $langKey = 'activity_logs.fields.'.$key;
        $label = __($langKey);
        if ($label !== $langKey) {
            return $label;
        }

        return ucfirst(str_replace('_', ' ', $key));
    }

    public static function propLabel(string $key): string
    {
        $langKey = 'activity_logs.prop.'.$key;
        $label = __($langKey);
        if ($label !== $langKey) {
            return $label;
        }

        return self::fieldLabel($key);
    }

    public static function formatValue($value): string
    {
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if (is_array($value)) {
            $flat = [];
            array_walk_recursive($value, function ($v, $k) use (&$flat) {
                if (! is_array($v) && ! is_object($v)) {
                    $flat[] = $k.': '.$v;
                }
            });

            return $flat ? implode(', ', $flat) : '—';
        }
        if ($value === null || $value === '') {
            return '—';
        }

        return Str::limit((string) $value, 200);
    }

    protected static function subjectName(array $properties): ?string
    {
        $input = $properties['input'] ?? [];
        if (! is_array($input)) {
            return null;
        }

        foreach (['name', 'name_en', 'name_ar', 'title', 'email', 'phone'] as $key) {
            if (! empty($input[$key]) && is_scalar($input[$key])) {
                return (string) $input[$key];
            }
        }

        return null;
    }
}
