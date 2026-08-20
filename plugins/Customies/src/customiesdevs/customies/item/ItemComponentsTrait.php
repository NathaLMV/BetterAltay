<?php
declare(strict_types=1);

namespace customiesdevs\customies\item;

use customiesdevs\customies\item\component\CanDestroyInCreativeComponent;
use customiesdevs\customies\item\component\DamageComponent;
use customiesdevs\customies\item\component\DisplayNameComponent;
use customiesdevs\customies\item\component\DurabilityComponent;
use customiesdevs\customies\item\component\FoodComponent;
use customiesdevs\customies\item\component\FuelComponent;
use customiesdevs\customies\item\component\HandEquippedComponent;
use customiesdevs\customies\item\component\IconComponent;
use customiesdevs\customies\item\component\ItemComponent;
use customiesdevs\customies\item\component\MaxStackSizeComponent;
use customiesdevs\customies\item\component\ProjectileComponent;
use customiesdevs\customies\item\component\ThrowableComponent;
use customiesdevs\customies\item\component\UseAnimationComponent;
use customiesdevs\customies\item\component\UseDurationComponent;
use customiesdevs\customies\item\component\WearableComponent;
use pocketmine\inventory\ArmorInventory;
use pocketmine\item\Armor;
use pocketmine\item\Consumable;
use pocketmine\item\Durable;
use pocketmine\item\FoodSource;
use pocketmine\item\ProjectileItem;
use pocketmine\item\Sword;
use pocketmine\item\Tool;

trait ItemComponentsTrait{

	/** @var ItemComponent[] */
	private array $components = [];

	public function addComponent(ItemComponent $component) : void{
		$this->components[$component->getName()] = $component;
	}

	public function hasComponent(string $name) : bool{
		return isset($this->components[$name]);
	}

	/**
	 * @return ItemComponent[]
	 */
	public function getComponents() : array{
		return $this->components;
	}

	/**
	 * Initialises the item with the default components inferred from the existing item properties.
	 */
	protected function initComponent(string $texture) : void{
		$this->addComponent(new IconComponent($texture));
		$this->addComponent(new CanDestroyInCreativeComponent());
		$this->addComponent(new MaxStackSizeComponent($this->getMaxStackSize()));

		if($this instanceof Armor){
			$slot = match($this->getArmorSlot()){
				ArmorInventory::SLOT_HEAD => WearableComponent::SLOT_ARMOR_HEAD,
				ArmorInventory::SLOT_CHEST => WearableComponent::SLOT_ARMOR_CHEST,
				ArmorInventory::SLOT_LEGS => WearableComponent::SLOT_ARMOR_LEGS,
				ArmorInventory::SLOT_FEET => WearableComponent::SLOT_ARMOR_FEET,
				default => WearableComponent::SLOT_ARMOR
			};
			$this->addComponent(new WearableComponent($slot, $this->getDefensePoints()));
		}

		if($this instanceof Consumable){
			$food = $this instanceof FoodSource;
			if($food){
				$this->addComponent(new FoodComponent(!$this->requiresHunger(), $this->getFoodRestore(), $this->getSaturationRestore()));
			}
			$this->addComponent(new UseAnimationComponent($food ? UseAnimationComponent::ANIMATION_EAT : UseAnimationComponent::ANIMATION_DRINK));
			$this->addComponent(new UseDurationComponent(20));
		}

		if($this instanceof Durable){
			$this->addComponent(new DurabilityComponent($this->getMaxDurability()));
		}

		if($this instanceof ProjectileItem){
			$this->addComponent(new ProjectileComponent(1.25, "projectile"));
			$this->addComponent(new ThrowableComponent(true));
		}

		if($this->getName() !== "Unknown"){
			$this->addComponent(new DisplayNameComponent($this->getName()));
		}

		if($this->getFuelTime() > 0){
			$this->addComponent(new FuelComponent((float) $this->getFuelTime()));
		}

		if($this->getAttackPoints() > 0){
			$this->addComponent(new DamageComponent($this->getAttackPoints()));
		}

		if($this instanceof Tool){
			$this->addComponent(new HandEquippedComponent());
			if($this instanceof Sword){
				$this->addComponent(new CanDestroyInCreativeComponent(false));
			}
		}
	}
}
