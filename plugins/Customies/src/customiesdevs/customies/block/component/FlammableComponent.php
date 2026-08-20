<?php
declare(strict_types=1);

namespace customiesdevs\customies\block\component;

use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;

class FlammableComponent implements BlockComponent{

	private int $catchChanceModifier;
	private int $destroyChanceModifier;

	/**
	 * Describes the flammable properties for this block.
	 *
	 * @param int $catchChanceModifier   Chance that this block will catch flame when next to a fire. Planks use 5.
	 * @param int $destroyChanceModifier Chance that this block will be destroyed by flames. Planks use 20.
	 */
	public function __construct(int $catchChanceModifier = 5, int $destroyChanceModifier = 20){
		$this->catchChanceModifier = $catchChanceModifier;
		$this->destroyChanceModifier = $destroyChanceModifier;
	}

	public function getName() : string{
		return "minecraft:flammable";
	}

	public function getValue() : CompoundTag{
		return new CompoundTag("", [
			new IntTag("catch_chance_modifier", $this->catchChanceModifier),
			new IntTag("destroy_chance_modifier", $this->destroyChanceModifier)
		]);
	}
}
