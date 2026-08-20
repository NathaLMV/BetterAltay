<?php
declare(strict_types=1);

namespace customiesdevs\customies\block\permutations;

use customiesdevs\customies\util\NBT;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;

final class BlockProperty{

	private string $name;
	/** @var mixed[] */
	private array $values;

	/**
	 * @param mixed[] $values
	 */
	public function __construct(string $name, array $values){
		$this->name = $name;
		$this->values = $values;
	}

	/**
	 * Returns the name of the block property provided in the constructor.
	 */
	public function getName() : string{
		return $this->name;
	}

	/**
	 * Returns the array of possible values of the block property provided in the constructor.
	 *
	 * @return mixed[]
	 */
	public function getValues() : array{
		return $this->values;
	}

	/**
	 * Returns the block property in the correct NBT format supported by the client.
	 */
	public function toNBT() : CompoundTag{
		$enum = new ListTag("enum");
		foreach($this->values as $value){
			$tag = NBT::getTagType("", $value);
			if($tag !== null){
				$enum->push($tag);
			}
		}
		return new CompoundTag("", [
			new StringTag("name", $this->name),
			$enum
		]);
	}
}
