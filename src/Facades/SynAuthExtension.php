<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * SynAuth Extension Facade
 *
 * Provides a clean API for accessing the ExtensionManager service.
 *
 * @method static void registerField(string $name, array $config)
 * @method static void registerFormHook(string $formClass, \Closure $callback)
 * @method static void registerValidation(string $formClass, array $rules, array $messages = [])
 * @method static void registerModelTrait(string $trait)
 * @method static void overrideComponent(string $original, string $replacement)
 * @method static \Illuminate\Support\Collection getFields()
 * @method static array getFillableFields()
 * @method static array getFieldCasts()
 * @method static array getHiddenFields()
 * @method static array getFormHooks(string $formClass)
 * @method static array getValidationRules(string $formClass)
 * @method static array getValidationMessages(string $formClass)
 * @method static array getModelTraits()
 * @method static string|null getComponentOverride(string $original)
 * @method static bool hasField(string $field)
 *
 * @see \VmEngine\SynAuth\Services\ExtensionManager
 * @package VmEngine\SynAuth\Facades
 */
class SynAuthExtension extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor(): string
    {
        return 'synauth.extension';
    }
}
