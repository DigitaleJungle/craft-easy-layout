<?php
namespace digitalejungle\crafteasylayout\behaviors;
use yii\base\Behavior;
use digitalejungle\crafteasylayout\Plugin;

class EasyLayoutBehavior extends Behavior
{

    public ?array $tempLayoutData = null;
    
    private ?array $_cache = null;
    private const KEYS = ['start', 'end', 'width', 'offset'];

    public function canGetProperty($name, $checkVars = true): bool
    {
        return in_array($name, self::KEYS, true) || parent::canGetProperty($name, $checkVars);
    }

    private function _load(): void
    {
        if ($this->_cache === null) {
            $this->_cache = Plugin::getInstance()
                ->getLayoutService()
                ->getBlockData($this->owner->id)   // returns ['start'=>…,'end'=>…]
              ?: array_fill_keys(self::KEYS, null);
        }
    }

    public function __get($name)
    {
        if (in_array($name, self::KEYS, true)) {
            $this->_load();
            return $this->_cache[$name];
        }
        return parent::__get($name);
    }
}