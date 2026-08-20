<?php
declare(strict_types=1);

namespace customiesdevs\customies\block\component;

use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\StringTag;

class DisplayNameComponent implements BlockComponent{

	private string $displayName;

	/**
	 * Specifies the language file key that maps to what text will be displayed when you hover over the block in your
	 * inventory and hotbar. If the string given cannot be resolved as a loc string, the raw string is displayed.
	 */
	public function __construct(string $displayName){
		$this->displayName = $displayName;
	}

	public function getName() : string{
		return "minecraft:display_name";
	}

	public function getValue() : CompoundTag{
		return new CompoundTag("", [new StringTag("value", $this->displayName)]);
	}
}
