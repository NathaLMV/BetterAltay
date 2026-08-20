<?php
declare(strict_types=1);

namespace customiesdevs\customies;

use customiesdevs\customies\block\CustomiesBlockFactory;
use customiesdevs\customies\item\CustomiesItemFactory;
use customiesdevs\customies\util\IdCache;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;

final class Customies extends PluginBase{

	private ?IdCache $cache = null;

	public function onLoad() : void{
		//The ID cache has to exist before any plugin registers a block or an item, which they are expected to do in
		//their own onEnable().
		@mkdir($this->getDataFolder(), 0777, true);
		$this->cache = new IdCache($this->getDataFolder() . "idcache.json");
		CustomiesBlockFactory::getInstance()->setCache($this->cache);
		CustomiesItemFactory::getInstance()->setCache($this->cache);
	}

	public function onEnable() : void{
		$this->getServer()->getPluginManager()->registerEvents(new CustomiesListener(), $this);

		$this->getScheduler()->scheduleDelayedTask(new ClosureTask(static function(int $currentTick) : void{
			//This task runs with a 0 tick delay so it is executed as soon as the server has started. Plugins should
			//register their custom blocks, items and entities in onEnable() before this runs.
			CustomiesBlockFactory::getInstance()->addWorkerInitHook();
		}), 0);
	}

	public function onDisable() : void{
		$this->cache?->save();
	}
}
