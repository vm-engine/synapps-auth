<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Traits;

use VmEngine\SynAuth\Facades\SynAuthExtension;

/**
 * HasExtensibleProperties Trait
 *
 * Allows Livewire components to handle dynamic properties from extension fields.
 * Enables modules to add custom fields to forms without modifying core components.
 *
 * @package VmEngine\SynAuth\Traits
 */
trait HasExtensibleProperties
{
    /**
     * Storage for extension field data
     *
     * @var array
     */
    protected array $extensionData = [];

    /**
     * Get a dynamic property value.
     * Intercepts access to extension fields.
     *
     * @param string $property
     * @return mixed
     */
    public function __get($property)
    {
        // Check if this is an extension field
        if (SynAuthExtension::hasField($property)) {
            return $this->extensionData[$property] ?? null;
        }

        // Fall back to parent behavior for non-extension properties
        return parent::__get($property);
    }

    /**
     * Set a dynamic property value.
     * Intercepts assignment to extension fields.
     *
     * @param string $property
     * @param mixed $value
     * @return void
     */
    public function __set($property, $value)
    {
        // Check if this is an extension field
        if (SynAuthExtension::hasField($property)) {
            $this->extensionData[$property] = $value;
            return;
        }

        // Fall back to parent behavior for non-extension properties
        parent::__set($property, $value);
    }

    /**
     * Load extension data from a model.
     * Call this in mount() or when loading a model for editing.
     *
     * @param mixed $model The User model instance
     * @return void
     */
    protected function loadExtensionData($model): void
    {
        $fields = SynAuthExtension::getFields();

        foreach ($fields as $field => $config) {
            if (isset($model->{$field})) {
                $this->extensionData[$field] = $model->{$field};
            }
        }
    }

    /**
     * Get extension data for saving.
     * Call this when building the data array for create/update.
     *
     * @return array
     */
    protected function getExtensionData(): array
    {
        return collect($this->extensionData)
            ->filter(fn($value, $key) => SynAuthExtension::hasField($key))
            ->toArray();
    }

    /**
     * Clear all extension data.
     * Useful for resetting the form.
     *
     * @return void
     */
    protected function clearExtensionData(): void
    {
        $this->extensionData = [];
    }

    /**
     * Check if an extension field has a value.
     *
     * @param string $field
     * @return bool
     */
    protected function hasExtensionValue(string $field): bool
    {
        return isset($this->extensionData[$field]) && $this->extensionData[$field] !== null;
    }

    /**
     * Set an extension field value.
     *
     * @param string $field
     * @param mixed $value
     * @return void
     */
    protected function setExtensionValue(string $field, $value): void
    {
        if (SynAuthExtension::hasField($field)) {
            $this->extensionData[$field] = $value;
        }
    }

    /**
     * Get an extension field value.
     *
     * @param string $field
     * @param mixed $default
     * @return mixed
     */
    protected function getExtensionValue(string $field, $default = null)
    {
        return $this->extensionData[$field] ?? $default;
    }
}
