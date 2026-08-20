<?php
declare(strict_types=1);

namespace customiesdevs\customies\util;

use pocketmine\block\Block;
use pocketmine\network\mcpe\convert\RuntimeBlockMapping;

final class BlockUtils{

	private function __construct(){
		//NOOP
	}

	/**
	 * Returns the bedrock identifier ("minecraft:stone", "customies:example_block", ...) of the provided block.
	 *
	 * Custom blocks are resolved as well, because they are inserted in to the block palette when they are registered.
	 */
	public static function getStateName(Block $block) : string{
		$state = RuntimeBlockMapping::getBedrockKnownStates()[$block->getRuntimeId()] ?? null;
		return $state !== null ? $state->getString("name", "minecraft:air") : "minecraft:air";
	}
}
