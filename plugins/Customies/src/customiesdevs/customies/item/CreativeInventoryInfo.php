<?php
declare(strict_types=1);

namespace customiesdevs\customies\item;

final class CreativeInventoryInfo{

	public const CATEGORY_ALL = "all";
	public const CATEGORY_COMMANDS = "commands";
	public const CATEGORY_CONSTRUCTION = "construction";
	public const CATEGORY_EQUIPMENT = "equipment";
	public const CATEGORY_ITEMS = "items";
	public const CATEGORY_NATURE = "nature";

	public const NONE = "none";
	public const GROUP_ANVIL = "itemGroup.name.anvil";
	public const GROUP_ARROW = "itemGroup.name.arrow";
	public const GROUP_AXE = "itemGroup.name.axe";
	public const GROUP_BANNER = "itemGroup.name.banner";
	public const GROUP_BANNER_PATTERN = "itemGroup.name.banner_pattern";
	public const GROUP_BED = "itemGroup.name.bed";
	public const GROUP_BOAT = "itemGroup.name.boat";
	public const GROUP_BOOTS = "itemGroup.name.boots";
	public const GROUP_BUTTONS = "itemGroup.name.buttons";
	public const GROUP_CHALKBOARD = "itemGroup.name.chalkboard";
	public const GROUP_CHEST = "itemGroup.name.chest";
	public const GROUP_CHESTPLATE = "itemGroup.name.chestplate";
	public const GROUP_CONCRETE = "itemGroup.name.concrete";
	public const GROUP_CONCRETE_POWDER = "itemGroup.name.concretePowder";
	public const GROUP_COOKED_FOOD = "itemGroup.name.cookedFood";
	public const GROUP_COPPER = "itemGroup.name.copper";
	public const GROUP_CORAL = "itemGroup.name.coral";
	public const GROUP_CORAL_DECORATIONS = "itemGroup.name.coral_decorations";
	public const GROUP_CROP = "itemGroup.name.crop";
	public const GROUP_DOOR = "itemGroup.name.door";
	public const GROUP_DYE = "itemGroup.name.dye";
	public const GROUP_ENCHANTED_BOOK = "itemGroup.name.enchantedBook";
	public const GROUP_FENCE = "itemGroup.name.fence";
	public const GROUP_FENCE_GATE = "itemGroup.name.fenceGate";
	public const GROUP_FIREWORK = "itemGroup.name.firework";
	public const GROUP_FIREWORK_STARS = "itemGroup.name.fireworkStars";
	public const GROUP_FLOWER = "itemGroup.name.flower";
	public const GROUP_GLASS = "itemGroup.name.glass";
	public const GROUP_GLASS_PANE = "itemGroup.name.glassPane";
	public const GROUP_GLAZED_TERRACOTTA = "itemGroup.name.glazedTerracotta";
	public const GROUP_GRASS = "itemGroup.name.grass";
	public const GROUP_HELMET = "itemGroup.name.helmet";
	public const GROUP_HOE = "itemGroup.name.hoe";
	public const GROUP_HORSE_ARMOR = "itemGroup.name.horseArmor";
	public const GROUP_LEAVES = "itemGroup.name.leaves";
	public const GROUP_LEGGINGS = "itemGroup.name.leggings";
	public const GROUP_LINGERING_POTION = "itemGroup.name.lingeringPotion";
	public const GROUP_LOG = "itemGroup.name.log";
	public const GROUP_MINECART = "itemGroup.name.minecart";
	public const GROUP_MISC_FOOD = "itemGroup.name.miscFood";
	public const GROUP_MOB_EGGS = "itemGroup.name.mobEgg";
	public const GROUP_MONSTER_STONE_EGG = "itemGroup.name.monsterStoneEgg";
	public const GROUP_MUSHROOM = "itemGroup.name.mushroom";
	public const GROUP_NETHERWART_BLOCK = "itemGroup.name.netherWartBlock";
	public const GROUP_ORE = "itemGroup.name.ore";
	public const GROUP_PERMISSION = "itemGroup.name.permission";
	public const GROUP_PICKAXE = "itemGroup.name.pickaxe";
	public const GROUP_PLANKS = "itemGroup.name.planks";
	public const GROUP_POTION = "itemGroup.name.potion";
	public const GROUP_PRESSURE_PLATE = "itemGroup.name.pressurePlate";
	public const GROUP_RAIL = "itemGroup.name.rail";
	public const GROUP_RAW_FOOD = "itemGroup.name.rawFood";
	public const GROUP_RECORD = "itemGroup.name.record";
	public const GROUP_SANDSTONE = "itemGroup.name.sandstone";
	public const GROUP_SAPLING = "itemGroup.name.sapling";
	public const GROUP_SEED = "itemGroup.name.seed";
	public const GROUP_SHOVEL = "itemGroup.name.shovel";
	public const GROUP_SHULKER_BOX = "itemGroup.name.shulkerBox";
	public const GROUP_SIGN = "itemGroup.name.sign";
	public const GROUP_SKULL = "itemGroup.name.skull";
	public const GROUP_SLAB = "itemGroup.name.slab";
	public const GROUP_SPLASH_POTION = "itemGroup.name.splashPotion";
	public const GROUP_STAINED_CLAY = "itemGroup.name.stainedClay";
	public const GROUP_STAIRS = "itemGroup.name.stairs";
	public const GROUP_STONE = "itemGroup.name.stone";
	public const GROUP_STONE_BRICK = "itemGroup.name.stoneBrick";
	public const GROUP_SWORD = "itemGroup.name.sword";
	public const GROUP_TRAPDOOR = "itemGroup.name.trapdoor";
	public const GROUP_WALLS = "itemGroup.name.walls";
	public const GROUP_WOOD = "itemGroup.name.wood";
	public const GROUP_WOOL = "itemGroup.name.wool";
	public const GROUP_WOOL_CARPET = "itemGroup.name.woolCarpet";
	public const GROUP_CANDLES = "itemGroup.name.candles";
	public const GROUP_GOAT_HORN = "itemGroup.name.goatHorn";

	private string $category;
	private string $group;

	/**
	 * Returns a default type which puts the item in to the "all" category and no sub group.
	 */
	public static function DEFAULT() : self{
		return new self(self::CATEGORY_ALL, self::NONE);
	}

	public function __construct(string $category = self::NONE, string $group = self::NONE){
		$this->category = $category;
		$this->group = $group;
	}

	/**
	 * Returns the category the item is part of.
	 */
	public function getCategory() : string{
		return $this->category;
	}

	/**
	 * Returns the numeric representation of the category the item is part of.
	 */
	public function getNumericCategory() : int{
		return match($this->category){
			self::CATEGORY_CONSTRUCTION => 1,
			self::CATEGORY_NATURE => 2,
			self::CATEGORY_EQUIPMENT => 3,
			self::CATEGORY_ITEMS => 4,
			default => 0
		};
	}

	/**
	 * Returns the group the item is part of, if any.
	 */
	public function getGroup() : string{
		return $this->group;
	}
}
