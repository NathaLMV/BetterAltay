<?php
declare(strict_types=1);

namespace customiesdevs\customies\block\permutations;

use pocketmine\block\Block;
use pocketmine\item\Item;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\Player;

/**
 * Gives a custom block four horizontal rotations. The rotation is stored in the block metadata, so a block using this
 * trait must not define any additional block properties.
 */
trait RotatableTrait{

	/**
	 * The values match the horizontal Vector3::SIDE_* constants used by BetterAltay.
	 *
	 * @return BlockProperty[]
	 */
	public function getBlockProperties() : array{
		return [
			new BlockProperty("customies:rotation", [
				Vector3::SIDE_NORTH,
				Vector3::SIDE_SOUTH,
				Vector3::SIDE_WEST,
				Vector3::SIDE_EAST
			])
		];
	}

	/**
	 * @return Permutation[]
	 */
	public function getPermutations() : array{
		return [
			(new Permutation("q.block_property('customies:rotation') == " . Vector3::SIDE_NORTH))
				->withComponent("minecraft:transformation", self::rotationTag(0)),
			(new Permutation("q.block_property('customies:rotation') == " . Vector3::SIDE_SOUTH))
				->withComponent("minecraft:transformation", self::rotationTag(2)),
			(new Permutation("q.block_property('customies:rotation') == " . Vector3::SIDE_WEST))
				->withComponent("minecraft:transformation", self::rotationTag(1)),
			(new Permutation("q.block_property('customies:rotation') == " . Vector3::SIDE_EAST))
				->withComponent("minecraft:transformation", self::rotationTag(3))
		];
	}

	private static function rotationTag(int $ry) : CompoundTag{
		return new CompoundTag("", [
			new IntTag("RX", 0),
			new IntTag("RY", $ry),
			new IntTag("RZ", 0),
			new FloatTag("SX", 1.0),
			new FloatTag("SY", 1.0),
			new FloatTag("SZ", 1.0),
			new FloatTag("TX", 0.0),
			new FloatTag("TY", 0.0),
			new FloatTag("TZ", 0.0)
		]);
	}

	/**
	 * @return mixed[]
	 */
	public function getCurrentBlockProperties() : array{
		return [$this->getFacing()];
	}

	/**
	 * Returns the horizontal Vector3::SIDE_* value the block is currently facing.
	 */
	public function getFacing() : int{
		return Permutations::fromMeta($this, $this->getDamage() & Permutations::getStateBitmask($this))[0] ?? Vector3::SIDE_NORTH;
	}

	public function setFacing(int $facing) : void{
		$values = $this->getBlockProperties()[0]->getValues();
		$meta = array_search($facing, $values, true);
		if($meta !== false){
			$this->setDamage((int) $meta);
		}
	}

	public function place(Item $item, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, Player $player = null) : bool{
		if($player !== null){
			//Player::getDirection() returns a compass direction (0 = south, 1 = west, 2 = north, 3 = east).
			$this->setFacing([
				Vector3::SIDE_SOUTH,
				Vector3::SIDE_WEST,
				Vector3::SIDE_NORTH,
				Vector3::SIDE_EAST
			][$player->getDirection() ?? 0]);
		}
		return parent::place($item, $blockReplace, $blockClicked, $face, $clickVector, $player);
	}
}
