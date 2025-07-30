<?php
namespace digitalejungle\crafteasylayout\behaviors;
use yii\base\Behavior;
use digitalejungle\crafteasylayout\Plugin;

/**
 * EasyLayoutBehavior adds layout properties to Craft CMS elements
 * 
 * This behavior provides access to layout data properties (start, end, width, offset)
 * for elements that are part of a layout system. It uses lazy loading to fetch
 * layout data only when needed.
 */
class EasyLayoutBehavior extends Behavior
{
    /**
     * Temporary storage for layout data during processing
     */
    public ?array $tempLayoutData = null;
    
    /**
     * Internal cache for loaded layout data
     */
    private ?array $_cache = null;
    
    /**
     * Available layout property keys
     */
    private const KEYS = ['start', 'end', 'width', 'offset'];

    /**
     * Check if a property can be accessed via this behavior
     * 
     * @param string $name Property name to check
     * @param bool $checkVars Whether to check variables
     * @return bool True if property is accessible
     */
    public function canGetProperty($name, $checkVars = true): bool
    {
        return in_array($name, self::KEYS, true) || parent::canGetProperty($name, $checkVars);
    }

    /**
     * Lazy load layout data from the database
     * 
     * Fetches layout block data for the owner element and caches it.
     * If no data exists, fills with null values for all keys.
     */
    private function _load(): void
    {
        if ($this->_cache === null) {
            $this->_cache = Plugin::getInstance()
                ->getLayoutService()
                ->getBlockData($this->owner->id)   // returns ['start'=>…,'end'=>…]
              ?: array_fill_keys(self::KEYS, null);
        }
    }

    /**
     * Magic getter for layout properties
     * 
     * @param string $name Property name
     * @return mixed Property value or null if not found
     */
    public function __get($name)
    {
        if (in_array($name, self::KEYS, true)) {
            $this->_load();
            return $this->_cache[$name];
        }
        return parent::__get($name);
    }
}