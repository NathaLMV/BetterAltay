<?php
declare(strict_types=1);

namespace customiesdevs\customies\block;

use Closure;
use customiesdevs\customies\block\permutations\Permutable;
use customiesdevs\customies\block\permutations\Permutation;
use customiesdevs\customies\block\permutations\Permutations;
use customiesdevs\customies\item\CreativeInventoryInfo;
use customiesdevs\customies\item\CustomiesItemFactory;
use customiesdevs\customies\task\AsyncRegisterBlocksTask;
use customiesdevs\customies\util\CreativeInventory;
use customiesdevs\customies\util\IdCache;
use customiesdevs\customies\util\NBT;
use InvalidArgumentException;
use pocketmine\block\Block;
use pocketmine\block\BlockFactory;
use pocketmine\nbt\NBT as NBTConstants;
use pocketmine\nbt\NetworkLittleEndianNBTStream;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\network\mcpe\protocol\types\BlockPaletteEntry;
use pocketmine\Server;
use pocketmine\utils\SingletonTrait;
use RuntimeException;
use function array_reverse;
use function base64_encode;
use function hash;
use function json_encode;
use function strcmp;
use function usort;

final class CustomiesBlockFactory{
	use SingletonTrait;

	/**
	 * Legacy block IDs are a single byte in the world format, so custom blocks have to take over one of the IDs which
	 * BetterAltay itself does not implement. There are roughly 37 of those.
	 */
	private const MAX_LEGACY_BLOCK_ID = 255;
	/**
	 * A permutable block stores the index of its permutation in the block metadata, which is only 4 bits wide.
	 */
	private const MAX_PERMUTATIONS = 16;

	/** @var BlockPaletteEntry[] */
	private array $blockPaletteEntries = [];
	/** @var Block[] */
	private array $customBlocks = [];
	/** @var int[] */
	private array $blockIds = [];
	/**
	 * IDs which are already spoken for, either because a block is using them or because they are reserved by the cache
	 * for a block which has not been registered yet.
	 *
	 * @var bool[]
	 * @phpstan-var array<int, bool>
	 */
	private array $reservedIds = [];
	/**
	 * Every entry is ["nbt" => base64 string, "legacy" => int], used to mirror the palette in async workers.
	 *
	 * @var array<int, array{nbt: string, legacy: int}>
	 */
	private array $workerStates = [];
	private ?IdCache $cache = null;

	/**
	 * @internal Called by the plugin when it is enabled.
	 */
	public function setCache(IdCache $cache) : void{
		$this->cache = $cache;
		foreach($cache->getBlockIds() as $id){
			$this->reservedIds[$id] = true;
		}
	}

	/**
	 * Adds a worker start hook to the async pool so the block palette is mirrored in to every worker thread. This is
	 * especially important for the workers which encode chunks, as using the wrong runtime ID mappings there results in
	 * almost every block showing up as the wrong thing client-side.
	 */
	public function addWorkerInitHook() : void{
		if($this->workerStates === []){
			return;
		}
		$server = Server::getInstance();
		$states = json_encode($this->workerStates);
		$server->getAsyncPool()->addWorkerStartHook(static function(int $worker) use ($server, $states) : void{
			$server->getAsyncPool()->submitTaskToWorker(new AsyncRegisterBlocksTask($states), $worker);
		});
	}

	/**
	 * Get a custom block from its identifier. An exception is thrown if the block is not registered.
	 */
	public function get(string $identifier) : Block{
		$block = $this->customBlocks[$identifier] ?? null;
		if($block === null){
			throw new InvalidArgumentException("Custom block " . $identifier . " is not registered");
		}
		return clone $block;
	}

	/**
	 * Returns the legacy block ID that was assigned to the provided identifier.
	 */
	public function getBlockId(string $identifier) : int{
		return $this->blockIds[$identifier] ?? throw new InvalidArgumentException("Custom block " . $identifier . " is not registered");
	}

	/**
	 * Returns all the block palette entries that need to be sent to the client in the StartGamePacket.
	 *
	 * @return BlockPaletteEntry[]
	 */
	public function getBlockPaletteEntries() : array{
		return $this->blockPaletteEntries;
	}

	/**
	 * Registers a block to the BlockFactory and all the required mappings.
	 *
	 * The closure is given the legacy block ID the block has to be constructed with. IDs are cached on disk so a block
	 * keeps the same ID across restarts.
	 *
	 * @phpstan-param Closure(int $id) : Block $blockFunc
	 */
	public function registerBlock(Closure $blockFunc, string $identifier, ?CreativeInventoryInfo $creativeInfo = null) : void{
		if(isset($this->customBlocks[$identifier])){
			throw new InvalidArgumentException("Custom block " . $identifier . " is already registered");
		}
		$id = $this->allocateBlockId($identifier);

		$block = $blockFunc($id);
		if(!$block instanceof Block){
			throw new InvalidArgumentException("Class returned from closure is not a Block");
		}
		if($block->getId() !== $id){
			throw new InvalidArgumentException("The block returned from the closure must use the ID it was given (expected " . $id . ", got " . $block->getId() . ")");
		}

		if($block instanceof Permutable && ($permutationCount = Permutations::getPermutationCount($block)) > self::MAX_PERMUTATIONS){
			throw new InvalidArgumentException("Custom block " . $identifier . " has " . $permutationCount . " permutations, but BetterAltay stores block states in 4 bits so at most " . self::MAX_PERMUTATIONS . " are supported");
		}

		BlockFactory::registerBlock($block, true);
		$this->customBlocks[$identifier] = $block;
		$this->blockIds[$identifier] = $id;
		CustomiesItemFactory::getInstance()->registerBlockItem($identifier, $block);

		$components = new CompoundTag("components");
		if($block instanceof BlockComponents){
			foreach($block->getComponents() as $component){
				$tag = $component->getValue();
				$tag->setName($component->getName());
				$components->setTag($tag);
			}
		}

		$propertiesTag = new CompoundTag("");
		if($block instanceof Permutable){
			$blockPropertyNames = $blockPropertyValues = $blockProperties = [];
			foreach($block->getBlockProperties() as $blockProperty){
				$blockPropertyNames[] = $blockProperty->getName();
				$blockPropertyValues[] = $blockProperty->getValues();
				$blockProperties[] = $blockProperty->toNBT();
			}

			$permutations = new ListTag("permutations", [], NBTConstants::TAG_Compound);
			foreach($block->getPermutations() as $permutation){
				$permutations->push($permutation->toNBT());
			}
			//The 'minecraft:on_player_placing' component is required for the client to predict block placement, which
			//makes it a smoother experience for the end user.
			$components->setTag(new CompoundTag("minecraft:on_player_placing"));
			$propertiesTag->setTag($permutations);
			//The client expects the properties in the reverse order of the cartesian product.
			$propertiesTag->setTag(new ListTag("properties", array_reverse($blockProperties), NBTConstants::TAG_Compound));

			foreach(Permutations::getCartesianProduct($blockPropertyValues) as $meta => $values){
				//A state is inserted for every possible permutation so all of them can be used and the palette stays in
				//sync with the client's.
				$states = new CompoundTag("states");
				foreach($values as $i => $value){
					$tag = NBT::getTagType($blockPropertyNames[$i], $value);
					if($tag !== null){
						$states->setTag($tag);
					}
				}
				$this->insertState($identifier, $states, $id, $meta);
			}
		}else{
			//A block without permutations only needs the one state.
			$this->insertState($identifier, new CompoundTag("states"), $id, 0);
		}
		BlockPalette::getInstance()->sortIfDirty();

		$creativeInfo ??= CreativeInventoryInfo::DEFAULT();
		$components->setTag(new CompoundTag("minecraft:creative_category", [
			new StringTag("category", $creativeInfo->getCategory()),
			new StringTag("group", $creativeInfo->getGroup())
		]));
		$propertiesTag->setTag($components);
		$propertiesTag->setTag(new CompoundTag("menu_category", [
			new StringTag("category", $creativeInfo->getCategory()),
			new StringTag("group", $creativeInfo->getGroup())
		]));
		$propertiesTag->setInt("molangVersion", 1);

		CreativeInventory::add($block->getPickedItem(), $creativeInfo);

		$this->blockPaletteEntries[] = new BlockPaletteEntry($identifier, $propertiesTag);
		$this->sortBlockPaletteEntries();
	}

	private function insertState(string $identifier, CompoundTag $states, int $id, int $meta) : void{
		$state = new CompoundTag("", [
			new StringTag("name", $identifier),
			$states
		]);
		BlockPalette::getInstance()->insertState($state, $id, $meta);
		$this->workerStates[] = [
			"nbt" => base64_encode((new NetworkLittleEndianNBTStream())->write($state)),
			"legacy" => ($id << 4) | $meta
		];
	}

	/**
	 * 1.20.60 added a "block_id" field which depends on the order of the block palette entries, so every time a block is
	 * added the entries have to be re-sorted and re-numbered to stay in sync with the client.
	 */
	private function sortBlockPaletteEntries() : void{
		usort($this->blockPaletteEntries, static function(BlockPaletteEntry $a, BlockPaletteEntry $b) : int{
			return strcmp(hash("fnv164", $a->getName()), hash("fnv164", $b->getName()));
		});
		foreach($this->blockPaletteEntries as $i => $entry){
			$entry->getStates()->setTag(new CompoundTag("vanilla_block_data", [
				new IntTag("block_id", 10000 + $i)
			]));
		}
	}

	private function allocateBlockId(string $identifier) : int{
		$cached = $this->cache !== null ? $this->cache->getBlockId($identifier) : null;
		if($cached !== null){
			if(BlockFactory::isRegistered($cached)){
				throw new RuntimeException("The block ID " . $cached . " cached for " . $identifier . " has been taken by another block");
			}
			return $cached;
		}
		//IDs that vanilla Minecraft does not use either are handed out first, so taking over the mapping of a vanilla
		//block BetterAltay happens not to implement is only done once those run out.
		foreach([true, false] as $preferUnmapped){
			for($id = self::MAX_LEGACY_BLOCK_ID; $id >= 0; $id--){
				if(BlockFactory::isRegistered($id) || isset($this->reservedIds[$id])){
					continue;
				}
				if($preferUnmapped && BlockPalette::getInstance()->isVanillaLegacyId($id)){
					continue;
				}
				$this->reservedIds[$id] = true;
				if($this->cache !== null){
					$this->cache->setBlockId($identifier, $id);
				}
				return $id;
			}
		}
		throw new RuntimeException("Ran out of free legacy block IDs, BetterAltay only has room for a limited number of custom blocks");
	}
}
