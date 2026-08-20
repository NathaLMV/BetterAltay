<?php
declare(strict_types=1);

namespace customiesdevs\customies\block\component;

use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;

class LightDampeningComponent implements BlockComponent{

	private int $dampening;

	/**
	 * The amount that light will be dampened when it passes through the block, in a range (0-15).
	 */
	public function __construct(int $dampening = 15){
		$this->dampening = $dampening;
	}

	public function getName() : string{
		return "minecraft:light_dampening";
	}

	public function getValue() : CompoundTag{
		return new CompoundTag("", [new ByteTag("lightLevel", $this->dampening)]);
	}
}
