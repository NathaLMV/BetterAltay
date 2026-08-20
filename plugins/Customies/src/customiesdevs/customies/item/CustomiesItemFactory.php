<?php
declare(strict_types=1);

namespace customiesdevs\customies\item;

use Closure;
use customiesdevs\customies\util\CreativeInventory;
use customiesdevs\customies\util\IdCache;
use customiesdevs\customies\util\NBT;
use InvalidArgumentException;
use pocketmine\block\Block;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\network\mcpe\convert\ItemTranslator;
use pocketmine\network\mcpe\convert\ItemTypeDictionary;
use pocketmine\network\mcpe\protocol\types\ItemTypeEntry;
use pocketmine\utils\SingletonTrait;
use ReflectionClass;
use RuntimeException;
use function array_values;

final class CustomiesItemFactory{
	use SingletonTrait;

	/**
	 * The first network ID handed out to a custom item. Vanilla item IDs currently span -1198 to 879, so this leaves a
	 * comfortable gap while staying inside the signed short the protocol uses.
	 */
	private const FIRST_ITEM_ID = 10000;
	private const LAST_ITEM_ID = 19999;
	/**
	 * Custom block items get a network ID derived from the legacy block ID so it is stable without extra bookkeeping.
	 */
	private const BLOCK_ITEM_ID_OFFSET = 20000;

	/** @var ItemTypeEntry[] */
	private array $itemTableEntries = [];
	/** @var int[] */
	private array $itemIds = [];
	private ?IdCache $cache = null;
	private int $nextItemId = self::FIRST_ITEM_ID;

	/**
	 * @internal Called by the plugin when it is enabled.
	 */
	public function setCache(IdCache $cache) : void{
		$this->cache = $cache;
		foreach($cache->getItemIds() as $id){
			if($id >= $this->nextItemId){
				$this->nextItemId = $id + 1;
			}
		}
	}

	/**
	 * Get a custom item from its identifier. An exception is thrown if the item is not registered.
	 */
	public function get(string $identifier, int $amount = 1) : Item{
		$id = $this->itemIds[$identifier] ?? null;
		if($id === null){
			throw new InvalidArgumentException("Custom item " . $identifier . " is not registered");
		}
		return ItemFactory::get($id, 0, $amount);
	}

	/**
	 * Returns the internal item ID that was assigned to the provided identifier.
	 */
	public function getItemId(string $identifier) : int{
		return $this->itemIds[$identifier] ?? throw new InvalidArgumentException("Custom item " . $identifier . " is not registered");
	}

	/**
	 * Returns the custom item entries which are appended to the item registry sent to the client.
	 *
	 * @return ItemTypeEntry[]
	 */
	public function getItemTableEntries() : array{
		return array_values($this->itemTableEntries);
	}

	/**
	 * Registers the item to the item factory and assigns it an ID. It also updates the required mappings and stores the
	 * item components if present.
	 *
	 * @phpstan-param Closure(int $id) : Item $itemFunc
	 */
	public function registerItem(Closure $itemFunc, string $identifier, ?CreativeInventoryInfo $creativeInfo = null) : void{
		if(isset($this->itemIds[$identifier])){
			throw new InvalidArgumentException("Custom item " . $identifier . " is already registered");
		}
		$itemId = $this->allocateItemId($identifier);

		$item = $itemFunc($itemId);
		if(!$item instanceof Item){
			throw new InvalidArgumentException("Class returned from closure is not an Item");
		}
		if($item->getId() !== $itemId){
			throw new InvalidArgumentException("The item returned from the closure must use the ID it was given (expected " . $itemId . ", got " . $item->getId() . ")");
		}

		ItemFactory::registerItem($item, true);
		$this->itemIds[$identifier] = $itemId;

		$componentBased = $item instanceof ItemComponents;
		$entry = new ItemTypeEntry($identifier, $itemId, $componentBased, $componentBased ? 1 : 0, $this->createItemNbt($item, $identifier, $itemId, $creativeInfo));
		$this->itemTableEntries[$identifier] = $entry;
		$this->registerCustomItemMapping($identifier, $itemId, $itemId, $entry);

		CreativeInventory::add($item, $creativeInfo);
	}

	/**
	 * Registers the mappings required for a custom block to become an item that can be held and placed.
	 */
	public function registerBlockItem(string $identifier, Block $block) : void{
		$blockId = $block->getId();
		$networkId = self::BLOCK_ITEM_ID_OFFSET + $blockId;
		$this->itemIds[$identifier] = $blockId;

		$entry = new ItemTypeEntry($identifier, $networkId, false, 2, new CompoundTag(""));
		$this->itemTableEntries[$identifier] = $entry;
		$this->registerCustomItemMapping($identifier, $blockId, $networkId, $entry);
	}

	/**
	 * Creates the component NBT data sent to the client for the item.
	 */
	private function createItemNbt(Item $item, string $identifier, int $itemId, ?CreativeInventoryInfo $creativeInfo) : CompoundTag{
		if(!$item instanceof ItemComponents){
			return new CompoundTag("");
		}

		$components = new CompoundTag("components");
		$properties = new CompoundTag("item_properties");
		foreach($item->getComponents() as $component){
			$tag = NBT::getTagType($component->getName(), $component->getValue());
			if($tag === null){
				throw new RuntimeException("Failed to get tag type for component " . $component->getName());
			}
			if($component->isProperty()){
				$properties->setTag($tag);
				continue;
			}
			$components->setTag($tag);
		}
		if($creativeInfo !== null){
			$properties->setInt("creative_category", $creativeInfo->getNumericCategory());
			$properties->setString("creative_group", $creativeInfo->getGroup());
		}
		$components->setTag($properties);

		return new CompoundTag("", [
			$components,
			new IntTag("id", $itemId),
			new StringTag("name", $identifier)
		]);
	}

	/**
	 * Registers a custom item in the global ItemTypeDictionary and ItemTranslator instances.
	 *
	 * Both classes build their lookup tables once at startup and offer no public API to extend them, so the backing
	 * properties are updated with reflection.
	 */
	private function registerCustomItemMapping(string $identifier, int $internalId, int $networkId, ItemTypeEntry $entry) : void{
		$dictionary = ItemTypeDictionary::getInstance();
		$reflection = new ReflectionClass($dictionary);

		//The custom entries are unioned in front of the existing ones so they take precedence: a legacy block ID that
		//BetterAltay does not implement can still be claimed by a vanilla item mapping, which has to be replaced for the
		//custom block item to be translated correctly.
		foreach([
			"intToStringIdMap" => [$networkId => $identifier],
			"stringToIntMap" => [$identifier => $networkId]
		] as $propertyName => $addition){
			$property = $reflection->getProperty($propertyName);
			$property->setAccessible(true);
			$property->setValue($dictionary, $addition + $property->getValue($dictionary));
		}

		$itemTypes = $reflection->getProperty("itemTypes");
		$itemTypes->setAccessible(true);
		$value = $itemTypes->getValue($dictionary);
		$value[] = $entry;
		$itemTypes->setValue($dictionary, $value);

		$translator = ItemTranslator::getInstance();
		$reflection = new ReflectionClass($translator);
		foreach([
			"simpleCoreToNetMapping" => [$internalId => $networkId],
			"simpleNetToCoreMapping" => [$networkId => $internalId],
			"simpleMappings" => [$identifier => $internalId]
		] as $propertyName => $addition){
			$property = $reflection->getProperty($propertyName);
			$property->setAccessible(true);
			$property->setValue($translator, $addition + $property->getValue($translator));
		}
	}

	private function allocateItemId(string $identifier) : int{
		$cached = $this->cache !== null ? $this->cache->getItemId($identifier) : null;
		if($cached !== null){
			return $cached;
		}
		if($this->nextItemId > self::LAST_ITEM_ID){
			throw new RuntimeException("Ran out of custom item IDs");
		}
		$id = $this->nextItemId++;
		if($this->cache !== null){
			$this->cache->setItemId($identifier, $id);
		}
		return $id;
	}
}
