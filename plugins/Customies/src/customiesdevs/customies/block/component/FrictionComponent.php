<?php
declare(strict_types=1);

namespace customiesdevs\customies\block\component;

use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\FloatTag;

class FrictionComponent implements BlockComponent{

	private float $friction;

	/**
	 * Describes the friction for this block in a range of `0.0` to `0.9`. Wood and dirt use `0.4`, ice uses `0.02`.
	 */
	public function __construct(float $friction){
		$this->friction = $friction;
	}

	public function getName() : string{
		return "minecraft:friction";
	}

	public function getValue() : CompoundTag{
		return new CompoundTag("", [new FloatTag("value", $this->friction)]);
	}
}
