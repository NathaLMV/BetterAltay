<?php
declare(strict_types=1);

namespace customiesdevs\customies\block;

use customiesdevs\customies\block\component\BlockComponent;

interface BlockComponents{

	/**
	 * Adds a component to the block that is returned in getComponents() so it can be sent over the network.
	 */
	public function addComponent(BlockComponent $component) : void;

	/**
	 * Returns whether the block has the component with the provided name.
	 */
	public function hasComponent(string $name) : bool;

	/**
	 * @return BlockComponent[]
	 */
	public function getComponents() : array;
}
