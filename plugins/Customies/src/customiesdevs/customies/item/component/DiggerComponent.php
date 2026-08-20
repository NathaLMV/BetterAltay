<?php
declare(strict_types=1);

namespace customiesdevs\customies\item\component;

use customiesdevs\customies\util\BlockUtils;
use pocketmine\block\Block;
use function array_map;
use function implode;

final class DiggerComponent implements ItemComponent{

	/** @var mixed[] */
	private array $destroySpeeds = [];
	private bool $useEfficiency;

	public function __construct(bool $useEfficiency){
		$this->useEfficiency = $useEfficiency;
	}

	public function getName() : string{
		return "minecraft:digger";
	}

	/**
	 * @return mixed[]
	 */
	public function getValue() : array{
		return [
			"use_efficiency" => $this->useEfficiency,
			"destroy_speeds" => $this->destroySpeeds
		];
	}

	public function isProperty() : bool{
		return false;
	}

	public function withBlocks(int $speed, Block ...$blocks) : self{
		foreach($blocks as $block){
			$this->destroySpeeds[] = [
				"block" => ["name" => BlockUtils::getStateName($block)],
				"speed" => $speed
			];
		}
		return $this;
	}

	public function withTags(int $speed, string ...$tags) : self{
		$query = implode(",", array_map(static fn(string $tag) => "'" . $tag . "'", $tags));
		$this->destroySpeeds[] = [
			"block" => ["tags" => "query.any_tag(" . $query . ")"],
			"speed" => $speed
		];
		return $this;
	}
}
