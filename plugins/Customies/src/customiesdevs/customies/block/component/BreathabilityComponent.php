<?php
declare(strict_types=1);

namespace customiesdevs\customies\block\component;

use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\StringTag;

class BreathabilityComponent implements BlockComponent{

	public const SOLID = "solid";
	public const AIR = "air";

	private string $breathability;

	/**
	 * Determines whether the block is breathable by defining if the block is treated as `solid` or as `air`. The
	 * default is `solid` if this component is omitted.
	 */
	public function __construct(string $breathability = self::SOLID){
		$this->breathability = $breathability;
	}

	public function getName() : string{
		return "minecraft:breathability";
	}

	public function getValue() : CompoundTag{
		return new CompoundTag("", [new StringTag("value", $this->breathability)]);
	}
}
