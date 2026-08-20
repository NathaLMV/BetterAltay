<?php
declare(strict_types=1);

namespace customiesdevs\customies\block\component;

use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\ShortTag;
use pocketmine\nbt\tag\StringTag;
use function is_bool;

class GeometryComponent implements BlockComponent{

	private string $geometry;
	private CompoundTag $boneVisibility;

	/**
	 * The description identifier of the geometry used to render this block. It must either match a geometry identifier
	 * from a loaded resource pack, or one of the vanilla identifiers ("minecraft:geometry.full_block" and
	 * "minecraft:geometry.cross").
	 */
	public function __construct(string $geometry = "minecraft:geometry.full_block"){
		$this->geometry = $geometry;
		$this->boneVisibility = new CompoundTag("bone_visibility");
	}

	public function getName() : string{
		return "minecraft:geometry";
	}

	public function getValue() : CompoundTag{
		return new CompoundTag("", [
			clone $this->boneVisibility,
			new StringTag("culling", ""),
			new StringTag("identifier", $this->geometry)
		]);
	}

	/**
	 * @param bool|string $visibility A boolean, or a molang expression which resolves to one.
	 */
	public function addBoneVisibility(string $boneName, $visibility) : self{
		if(is_bool($visibility)){
			$this->boneVisibility->setFloat($boneName, $visibility ? 1.0 : 0.0);
		}else{
			$this->boneVisibility->setTag(new CompoundTag($boneName, [
				new StringTag("expression", (string) $visibility),
				new ShortTag("version", 12)
			]));
		}
		return $this;
	}
}
