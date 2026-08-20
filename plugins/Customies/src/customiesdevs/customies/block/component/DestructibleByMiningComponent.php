<?php
declare(strict_types=1);

namespace customiesdevs\customies\block\component;

use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\FloatTag;

class DestructibleByMiningComponent implements BlockComponent{

	private float $secondsToDestroy;

	/**
	 * Sets the number of seconds it takes to destroy the block with base equipment.
	 */
	public function __construct(float $secondsToDestroy = 0.0){
		$this->secondsToDestroy = $secondsToDestroy;
	}

	public function getName() : string{
		return "minecraft:destructible_by_mining";
	}

	public function getValue() : CompoundTag{
		return new CompoundTag("", [new FloatTag("value", $this->secondsToDestroy)]);
	}
}
