<?php

namespace App\Support;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/**
 * Which boxes of each module's form must be filled in, read from the module's own validation rules, so the red star
 * in the panel can never say something else than the server does.
 */
final class RequiredFields
{
    /** @return array<string, string[]> module address ("banners") => names of the boxes */
    public static function all(): array
    {
        return Cache::remember('required-fields', 600, fn () => self::read());
    }

    private static function read(): array
    {
        $out = [];
        foreach (Route::getRoutes() as $route) {
            $action = $route->getActionName();
            if (!preg_match('~^api/v1/([a-z0-9-]+)/store$~', $route->uri(), $m) || !in_array('POST', $route->methods(), true) || !str_contains($action, '@')) {
                continue;
            }
            foreach ((new \ReflectionMethod(...explode('@', $action)))->getParameters() as $parameter) {
                $class = (string) $parameter->getType();
                if (is_subclass_of($class, FormRequest::class)) {
                    $out[$m[1]] = self::required((new $class())->rules());
                }
            }
        }

        return array_filter($out);
    }

    /** @return string[] */
    private static function required(array $rules): array
    {
        $must = fn ($rule) => in_array('required', array_map(fn ($part) => is_string($part) ? trim($part) : '', is_string($rule) ? explode('|', $rule) : (array) $rule), true);

        return array_values(array_filter(array_keys(array_filter($rules, $must)), fn ($name) => !str_contains($name, '.')));
    }
}
