<?php
declare(strict_types=1);

namespace customiesdevs\customies\item;

use customiesdevs\customies\item\component\ItemComponent;

interface ItemComponents{

	/**
	 * Adds a component to the item that is returned in getComponents() so it can be sent over the network.
	 */
	public function addComponent(ItemComponent $component) : void;

	/**
	 * Returns whether the item has the component with the provided name.
	 */
	public function hasComponent(string $name) : bool;

	/**
	 * @return ItemComponent[]
	 */
	public function getComponents() : array;
}
