<?php
declare(strict_types=1);

namespace customiesdevs\customies\util;

use customiesdevs\customies\item\CreativeInventoryInfo;
use pocketmine\item\Item;
use pocketmine\network\mcpe\mapper\CreativeItemMapper;
use pocketmine\network\mcpe\protocol\CreativeContentPacket;
use pocketmine\network\mcpe\protocol\types\inventory\CreativeGroupEntry;
use ReflectionClass;
use function count;

/**
 * Adds custom items and blocks to the creative inventory, creating the creative group they belong to if it does not
 * exist yet.
 */
final class CreativeInventory{

	private function __construct(){
		//NOOP
	}

	public static function add(Item $item, ?CreativeInventoryInfo $creativeInfo) : void{
		if($creativeInfo === null){
			return;
		}
		$categoryId = match($creativeInfo->getCategory()){
			CreativeInventoryInfo::CATEGORY_CONSTRUCTION => CreativeContentPacket::CATEGORY_CONSTRUCTION,
			CreativeInventoryInfo::CATEGORY_NATURE => CreativeContentPacket::CATEGORY_NATURE,
			CreativeInventoryInfo::CATEGORY_EQUIPMENT => CreativeContentPacket::CATEGORY_EQUIPMENT,
			CreativeInventoryInfo::CATEGORY_ITEMS => CreativeContentPacket::CATEGORY_ITEMS,
			//"all" and "commands" are not real creative tabs, so nothing is added for them.
			default => null
		};
		if($categoryId === null){
			return;
		}

		$mapper = CreativeItemMapper::getInstance();
		$mapper->initCreativeContent();

		$group = $creativeInfo->getGroup();
		if($group === CreativeInventoryInfo::NONE){
			$group = "";
		}
		Item::addCreativeItem($item, self::findOrCreateGroup($mapper, $categoryId, $group, $item));
	}

	private static function findOrCreateGroup(CreativeItemMapper $mapper, int $categoryId, string $name, Item $icon) : int{
		foreach($mapper->getGroups() as $groupId => $entry){
			if($entry->getCategoryId() === $categoryId and $entry->getCategoryName() === $name){
				return $groupId;
			}
		}

		//CreativeItemMapper has no public API for adding groups, so the backing array is appended to directly. The group
		//ID sent to the client is the index of the group in that array.
		$property = (new ReflectionClass($mapper))->getProperty("groups");
		$property->setAccessible(true);
		/** @var CreativeGroupEntry[] $groups */
		$groups = $property->getValue($mapper);
		$groupId = count($groups);
		$groups[$groupId] = new CreativeGroupEntry($categoryId, $name, $icon);
		$property->setValue($mapper, $groups);
		return $groupId;
	}
}
