<?php
declare(strict_types=1);

namespace customiesdevs\customies\block\component;

use pocketmine\nbt\tag\CompoundTag;

interface BlockComponent{

	/**
	 * Returns the name of the component.
	 */
	public function getName() : string;

	/**
	 * Returns the value of the component. The tag is renamed to the component name by the block factory.
	 */
	public function getValue() : CompoundTag;
}
