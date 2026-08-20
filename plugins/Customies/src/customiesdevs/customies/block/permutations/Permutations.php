<?php
declare(strict_types=1);

namespace customiesdevs\customies\block\permutations;

use InvalidArgumentException;
use function array_map;
use function array_product;
use function count;
use function current;
use function next;
use function reset;

final class Permutations{

	private function __construct(){
		//NOOP
	}

	/**
	 * Attempts to return an array of block properties from the provided meta value based on the possible permutations
	 * of the block.
	 *
	 * @return mixed[]
	 */
	public static function fromMeta(Permutable $block, int $meta) : array{
		$properties = self::getCartesianProduct(
			array_map(static fn(BlockProperty $blockProperty) => $blockProperty->getValues(), $block->getBlockProperties())
		)[$meta] ?? null;
		if($properties === null){
			throw new InvalidArgumentException("Unable to calculate permutations from block meta: " . $meta);
		}
		return $properties;
	}

	/**
	 * Attempts to convert the block in to a meta value based on the possible permutations of the block.
	 */
	public static function toMeta(Permutable $block) : int{
		$properties = self::getCartesianProduct(
			array_map(static fn(BlockProperty $blockProperty) => $blockProperty->getValues(), $block->getBlockProperties())
		);
		foreach($properties as $meta => $permutations){
			if($permutations === $block->getCurrentBlockProperties()){
				return $meta;
			}
		}
		throw new InvalidArgumentException("Unable to calculate block meta from current permutations");
	}

	/**
	 * Returns the number of possible permutations of the block.
	 */
	public static function getPermutationCount(Permutable $block) : int{
		return count(self::getCartesianProduct(
			array_map(static fn(BlockProperty $blockProperty) => $blockProperty->getValues(), $block->getBlockProperties())
		));
	}

	/**
	 * Returns the bitmask required to represent all the possible permutations of the block.
	 */
	public static function getStateBitmask(Permutable $block) : int{
		return self::getPermutationCount($block) - 1;
	}

	/**
	 * Returns a 2-dimensional array containing all possible combinations of the provided arrays using the cartesian
	 * product (https://en.wikipedia.org/wiki/Cartesian_product).
	 *
	 * @param mixed[][] $arrays
	 *
	 * @return mixed[][]
	 */
	public static function getCartesianProduct(array $arrays) : array{
		if($arrays === []){
			return [[]];
		}
		$result = [];
		$count = count($arrays) - 1;
		$combinations = array_product(array_map(static fn(array $array) => count($array), $arrays));
		for($i = 0; $i < $combinations; $i++){
			$result[] = array_map(static fn(array $array) => current($array), $arrays);
			for($j = $count; $j >= 0; $j--){
				if(next($arrays[$j])){
					break;
				}
				reset($arrays[$j]);
			}
		}
		return $result;
	}
}
