<?php
declare(strict_types=1);

namespace customiesdevs\customies\block\component;

use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\FloatTag;

class DestructibleByExplosionComponent implements BlockComponent{

	private float $explosionResistance;

	/**
	 * Sets the explosion resistance for the block. Greater values result in greater resistance to explosions.
	 */
	public function __construct(float $explosionResistance = 0.0){
		$this->explosionResistance = $explosionResistance;
	}

	public function getName() : string{
		return "minecraft:destructible_by_explosion";
	}

	public function getValue() : CompoundTag{
		return new CompoundTag("", [new FloatTag("value", $this->explosionResistance)]);
	}
}
