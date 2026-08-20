<?php
declare(strict_types=1);

namespace customiesdevs\customies\block;

use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\convert\RuntimeBlockMapping;
use pocketmine\utils\SingletonTrait;
use RuntimeException;
use function array_keys;
use function hash;
use function strcmp;
use function usort;

/**
 * Holds the whole block palette (vanilla + custom) and keeps the RuntimeBlockMapping in sync with it.
 *
 * Since 1.18.30 the client sorts every block in its palette using a fnv1-64 hash of the block name, so custom states
 * have to be inserted in exactly the right position, which shifts the runtime IDs of every state after them. Because of
 * that, the legacy <-> runtime mappings are rebuilt from scratch every time the palette changes.
 */
final class BlockPalette{
	use SingletonTrait;

	/**
	 * Every entry is [CompoundTag $state, ?int $vanillaRuntimeId, ?int $legacyFullId].
	 *
	 * @var array<int, array{CompoundTag, int|null, int|null}>
	 */
	private array $entries = [];
	/** @var CompoundTag[] */
	private array $customStates = [];
	/** @var CompoundTag[] */
	private array $states = [];

	/**
	 * @var int[]
	 * @phpstan-var array<int, int>
	 */
	private array $vanillaLegacyToRuntime;
	/**
	 * @var int[]
	 * @phpstan-var array<int, int>
	 */
	private array $vanillaRuntimeToLegacy;
	/**
	 * @var int[][]
	 * @phpstan-var array<string, array<int, int>>
	 */
	private array $vanillaSkullMapping;

	private bool $dirty = false;

	public function __construct(){
		$this->states = RuntimeBlockMapping::getBedrockKnownStates();
		$this->vanillaLegacyToRuntime = RuntimeBlockMapping::getLegacyToRuntimeMap();
		$this->vanillaRuntimeToLegacy = RuntimeBlockMapping::getRuntimeToLegacyMap();
		$this->vanillaSkullMapping = RuntimeBlockMapping::getSkullMapping();
		foreach($this->states as $runtimeId => $state){
			$this->entries[] = [$state, $runtimeId, null];
		}
	}

	/**
	 * Returns the full block palette in the order the client expects it in.
	 *
	 * @return CompoundTag[]
	 */
	public function getStates() : array{
		$this->sortIfDirty();
		return $this->states;
	}

	/**
	 * Returns only the states which were added by plugins.
	 *
	 * @return CompoundTag[]
	 */
	public function getCustomStates() : array{
		return $this->customStates;
	}

	/**
	 * Returns whether the provided legacy block ID is one that vanilla Minecraft itself uses.
	 *
	 * An ID which BetterAltay does not implement can still be mapped here, because the vanilla mapping tables cover
	 * every vanilla block. Taking one of those over for a custom block replaces the mapping, which only matters for
	 * worlds that were imported from vanilla and contain that block, so IDs that are free on both sides are preferred.
	 */
	public function isVanillaLegacyId(int $id) : bool{
		return isset($this->vanillaLegacyToRuntime[$id << 4]);
	}

	/**
	 * Inserts the provided state in to the palette, mapping it to the given legacy ID and metadata value.
	 */
	public function insertState(CompoundTag $state, int $legacyId, int $legacyMeta = 0) : void{
		if($state->getString("name", "") === ""){
			throw new RuntimeException("Block state must contain a StringTag called 'name'");
		}
		if($state->getCompoundTag("states") === null){
			throw new RuntimeException("Block state must contain a CompoundTag called 'states'");
		}
		$this->entries[] = [$state, null, ($legacyId << 4) | $legacyMeta];
		$this->customStates[] = $state;
		$this->dirty = true;
	}

	/**
	 * Rebuilds the palette if any states were inserted since the last time it was sorted.
	 */
	public function sortIfDirty() : void{
		if($this->dirty){
			$this->sort();
		}
	}

	/**
	 * Sorts the palette's block states in the order the client expects them in, and rebuilds every runtime ID mapping.
	 */
	private function sort() : void{
		//To sort the block palette we first split it up in to groups of states, because only the block name takes part
		//in the sorting; the states of one block keep the order they were added in.
		$groups = [];
		foreach($this->entries as $entry){
			$groups[$entry[0]->getString("name")][] = $entry;
		}

		$names = array_keys($groups);
		//As of 1.18.30, blocks are sorted using a fnv1-64 hash of their names.
		usort($names, static fn(string $a, string $b) => strcmp(hash("fnv164", $a), hash("fnv164", $b)));

		$states = [];
		/** @phpstan-var array<int, int> $remap old runtime ID -> new runtime ID */
		$remap = [];
		/** @phpstan-var array<int, int> $customMappings */
		$customMappings = [];
		$runtimeId = 0;
		foreach($names as $name){
			foreach($groups[$name] as [$state, $vanillaRuntimeId, $legacyFullId]){
				$states[$runtimeId] = $state;
				if($vanillaRuntimeId !== null){
					$remap[$vanillaRuntimeId] = $runtimeId;
				}
				if($legacyFullId !== null){
					$customMappings[$legacyFullId] = $runtimeId;
				}
				$runtimeId++;
			}
		}

		$legacyToRuntime = [];
		$runtimeToLegacy = [];
		foreach($this->vanillaLegacyToRuntime as $legacyFullId => $oldRuntimeId){
			$legacyToRuntime[$legacyFullId] = $remap[$oldRuntimeId];
		}
		foreach($this->vanillaRuntimeToLegacy as $oldRuntimeId => $legacyFullId){
			$runtimeToLegacy[$remap[$oldRuntimeId]] = $legacyFullId;
		}
		foreach($customMappings as $legacyFullId => $newRuntimeId){
			$legacyToRuntime[$legacyFullId] = $newRuntimeId;
			$runtimeToLegacy[$newRuntimeId] = $legacyFullId;
		}

		$skullMapping = [];
		foreach($this->vanillaSkullMapping as $name => $facings){
			foreach($facings as $facing => $oldRuntimeId){
				$skullMapping[$name][$facing] = $remap[$oldRuntimeId];
			}
		}

		RuntimeBlockMapping::setCustomStates($states, $legacyToRuntime, $runtimeToLegacy, $skullMapping);

		$this->states = $states;
		$this->dirty = false;
	}
}
