<?php
declare(strict_types=1);

namespace customiesdevs\customies\util;

use pocketmine\nbt\NBT as NBTConstants;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\NamedTag;
use pocketmine\nbt\tag\StringTag;
use function array_keys;
use function count;
use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_string;
use function range;

/**
 * Helper used to convert plain PHP values in to the named NBT tags used by the 3.x NBT library.
 *
 * Unlike the PocketMine-MP 5 version of Customies, every tag in this API carries its own name, so the name has to be
 * passed down to every nested tag that gets created.
 */
final class NBT{

	private function __construct(){
		//NOOP
	}

	/**
	 * Attempts to return the correct tag for the provided value.
	 *
	 * @param mixed $value
	 */
	public static function getTagType(string $name, $value) : ?NamedTag{
		if($value instanceof NamedTag){
			$tag = clone $value;
			$tag->setName($name);
			return $tag;
		}
		return match(true){
			is_array($value) => self::getArrayTag($name, $value),
			is_bool($value) => new ByteTag($name, $value ? 1 : 0),
			is_float($value) => new FloatTag($name, $value),
			is_int($value) => new IntTag($name, $value),
			is_string($value) => new StringTag($name, $value),
			default => null
		};
	}

	/**
	 * Creates a tag that is either a ListTag or a CompoundTag based on the data types of the keys in the provided array.
	 *
	 * @param mixed[] $array
	 */
	private static function getArrayTag(string $name, array $array) : NamedTag{
		if($array === [] || array_keys($array) === range(0, count($array) - 1)){
			//An empty list of TAG_End is rejected by some clients, so compounds are used as the safe default.
			$list = new ListTag($name, [], $array === [] ? NBTConstants::TAG_Compound : NBTConstants::TAG_End);
			foreach($array as $value){
				$tag = self::getTagType("", $value);
				if($tag !== null){
					$list->push($tag);
				}
			}
			return $list;
		}
		$tag = new CompoundTag($name);
		foreach($array as $key => $value){
			$child = self::getTagType((string) $key, $value);
			if($child !== null){
				$tag->setTag($child);
			}
		}
		return $tag;
	}
}
