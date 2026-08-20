<?php
declare(strict_types=1);

namespace customiesdevs\customies\block\component;

use pocketmine\math\Vector3;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\ListTag;

class SelectionBoxComponent implements BlockComponent{

	private bool $useSelectionBox;
	private Vector3 $origin;
	private Vector3 $size;

	/**
	 * Defines the area of the block that is selected by the player's cursor.
	 *
	 * @param bool    $useSelectionBox If selection should be enabled, default is set to `true`.
	 * @param Vector3 $origin          Minimal position of the bounds of the selection box, in the range (-8, 0, -8) to (8, 16, 8).
	 * @param Vector3 $size            Size of each side of the selection box. "origin" + "size" must stay within the same range.
	 */
	public function __construct(bool $useSelectionBox = true, ?Vector3 $origin = null, ?Vector3 $size = null){
		$this->useSelectionBox = $useSelectionBox;
		$this->origin = $origin ?? new Vector3(-8.0, 0.0, -8.0);
		$this->size = $size ?? new Vector3(16.0, 16.0, 16.0);
	}

	public function getName() : string{
		return "minecraft:selection_box";
	}

	public function getValue() : CompoundTag{
		return new CompoundTag("", [
			new ByteTag("enabled", $this->useSelectionBox ? 1 : 0),
			new ListTag("origin", [
				new FloatTag("", $this->origin->getX()),
				new FloatTag("", $this->origin->getY()),
				new FloatTag("", $this->origin->getZ())
			]),
			new ListTag("size", [
				new FloatTag("", $this->size->getX()),
				new FloatTag("", $this->size->getY()),
				new FloatTag("", $this->size->getZ())
			])
		]);
	}
}
