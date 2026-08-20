<?php
declare(strict_types=1);

namespace customiesdevs\customies\item\component;

use customiesdevs\customies\util\BlockUtils;
use pocketmine\block\Block;

final class BlockPlacerComponent implements ItemComponent{

	private Block $block;
	/** @var mixed[] */
	private array $useOn = [];

	public function __construct(Block $block){
		$this->block = $block;
	}

	public function getName() : string{
		return "minecraft:block_placer";
	}

	/**
	 * @return mixed[]
	 */
	public function getValue() : array{
		return [
			"block" => BlockUtils::getStateName($this->block),
			"use_on" => $this->useOn
		];
	}

	public function isProperty() : bool{
		return false;
	}

	public function useOn(Block ...$blocks) : self{
		foreach($blocks as $block){
			$this->useOn[] = ["name" => BlockUtils::getStateName($block)];
		}
		return $this;
	}
}
