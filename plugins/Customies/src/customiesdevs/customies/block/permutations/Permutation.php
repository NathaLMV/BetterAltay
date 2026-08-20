<?php
declare(strict_types=1);

namespace customiesdevs\customies\block\permutations;

use customiesdevs\customies\util\NBT;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\StringTag;

final class Permutation{

	private string $condition;
	private CompoundTag $components;

	public function __construct(string $condition){
		$this->condition = $condition;
		$this->components = new CompoundTag("components");
	}

	/**
	 * Returns the permutation with the provided component added to the current list of components.
	 *
	 * @param mixed $value
	 */
	public function withComponent(string $component, $value) : self{
		$tag = NBT::getTagType($component, $value);
		if($tag !== null){
			$this->components->setTag($tag);
		}
		return $this;
	}

	/**
	 * Returns the permutation in the correct NBT format supported by the client.
	 */
	public function toNBT() : CompoundTag{
		return new CompoundTag("", [
			new StringTag("condition", $this->condition),
			clone $this->components
		]);
	}
}
