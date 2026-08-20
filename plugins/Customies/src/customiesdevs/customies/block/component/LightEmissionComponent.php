<?php
declare(strict_types=1);

namespace customiesdevs\customies\block\component;

use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;

class LightEmissionComponent implements BlockComponent{

	private int $emission;

	/**
	 * The amount of light this block will emit in a range (0-15).
	 */
	public function __construct(int $emission = 0){
		$this->emission = $emission;
	}

	public function getName() : string{
		return "minecraft:light_emission";
	}

	public function getValue() : CompoundTag{
		return new CompoundTag("", [new ByteTag("emission", $this->emission)]);
	}
}
