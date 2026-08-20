<?php
declare(strict_types=1);

namespace customiesdevs\customies\block\component;

use customiesdevs\customies\block\Material;
use pocketmine\nbt\tag\CompoundTag;

class MaterialInstancesComponent implements BlockComponent{

	/** @var Material[] */
	private array $materials;

	/**
	 * @param Material[] $materials
	 */
	public function __construct(array $materials){
		$this->materials = $materials;
	}

	public function getName() : string{
		return "minecraft:material_instances";
	}

	public function getValue() : CompoundTag{
		$materials = new CompoundTag("materials");
		foreach($this->materials as $material){
			$materials->setTag($material->toNBT());
		}
		return new CompoundTag("", [
			new CompoundTag("mappings"),
			$materials
		]);
	}
}
