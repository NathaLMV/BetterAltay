# Customies for BetterAltay

A port of [Customies](https://github.com/CustomiesDevs/Customies) to **BetterAltay** (PocketMine-MP **3.28.0** API,
Minecraft: Bedrock 1.26.44 / protocol 2168). It adds support for custom blocks, custom items and custom entities.

> The upstream plugin targets PocketMine-MP 5 (API 5.1.3). BetterAltay is a fork of Altay and therefore still uses the
> PocketMine-MP 3.x API — legacy numeric block/item IDs, 4 bit block metadata, `pocketmine\level`, named NBT tags and so
> on. Every class has been rewritten against that API; the public surface was kept as close to upstream as the API
> allows so existing Customies code is easy to migrate.

## Installation

1. Copy the `Customies` folder into your server's `plugins/` directory (or build a `.phar` from it).
2. Apply the two core changes described in [Required core changes](#required-core-changes) — they are already applied in
   this repository.
3. Add `depend: [Customies]` to the `plugin.yml` of any plugin that registers custom content.

## Required core changes

Two small changes to BetterAltay itself are needed; both are no-ops until a plugin actually registers a custom block.

| File | Change |
| --- | --- |
| `src/pocketmine/network/mcpe/convert/RuntimeBlockMapping.php` | Adds `hasCustomStates()`, `setCustomStates()`, `getLegacyToRuntimeMap()` and `getRuntimeToLegacyMap()` so the block palette can be extended and re-sorted at runtime. |
| `src/pocketmine/level/format/SubChunk.php` | Sends chunks using the paletted subchunk format (version 8, network runtime IDs) instead of the legacy format **when custom blocks are registered**. The client resolves the legacy format through its own legacy ID table, which has no entry for custom blocks, so without this they would render as `update!` after a chunk reload. |

## Limits you need to know about

These come from the PocketMine-MP 3 world format, not from the port:

* **Custom blocks take a legacy block ID (0-255).** IDs which BetterAltay itself does not implement are handed out
  automatically, which leaves room for exactly **38 custom blocks**. Registering more throws an exception. Seven of
  those IDs are unused by vanilla Minecraft as well and are handed out first; the remaining 31 shadow a vanilla block
  BetterAltay does not implement, which only matters for worlds imported from vanilla that contain that block.
* **A block has 4 bits of metadata**, so a permutable block may have at most **16 permutations** in total (the product of
  all of its block properties).
* Assigned IDs are stored in `plugin_data/Customies/idcache.json` so blocks keep the same ID across restarts. **Do not
  delete that file** on a server that already has custom blocks placed in a world — every one of them would turn in to a
  different block.
* Custom items get IDs from 10000 upwards, custom block items get network ID `20000 + legacy block ID`.

## Usage

Register everything from your own plugin's `onEnable()`.

### Custom item

```php
use customiesdevs\customies\item\component\DurabilityComponent;
use customiesdevs\customies\item\CreativeInventoryInfo;
use customiesdevs\customies\item\CustomiesItemFactory;
use customiesdevs\customies\item\ItemComponents;
use customiesdevs\customies\item\ItemComponentsTrait;
use pocketmine\item\Item;

class Wrench extends Item implements ItemComponents{
	use ItemComponentsTrait;

	public function __construct(int $id){
		parent::__construct($id, 0, "Wrench");
		$this->initComponent("wrench"); // the texture name from your resource pack
		$this->addComponent(new DurabilityComponent(250));
	}

	public function getMaxStackSize() : int{
		return 1;
	}
}

// in onEnable():
CustomiesItemFactory::getInstance()->registerItem(
	static fn(int $id) => new Wrench($id),
	"customies:wrench",
	new CreativeInventoryInfo(CreativeInventoryInfo::CATEGORY_EQUIPMENT, CreativeInventoryInfo::GROUP_PICKAXE)
);

$item = CustomiesItemFactory::getInstance()->get("customies:wrench");
```

The closure is given the ID that was assigned to the item and **must** build the item with it.

### Custom block

```php
use customiesdevs\customies\block\BlockComponents;
use customiesdevs\customies\block\BlockComponentsTrait;
use customiesdevs\customies\block\CustomiesBlockFactory;
use customiesdevs\customies\item\CreativeInventoryInfo;
use pocketmine\block\Solid;

class RubyBlock extends Solid implements BlockComponents{
	use BlockComponentsTrait;

	public function __construct(int $id, int $meta = 0){
		parent::__construct($id, $meta, "Ruby Block");
		$this->initComponent("ruby_block"); // the texture name from your resource pack
	}

	public function getHardness() : float{
		return 3.0;
	}
}

// in onEnable():
CustomiesBlockFactory::getInstance()->registerBlock(
	static fn(int $id) => new RubyBlock($id),
	"customies:ruby_block",
	new CreativeInventoryInfo(CreativeInventoryInfo::CATEGORY_CONSTRUCTION, CreativeInventoryInfo::GROUP_STONE)
);

$block = CustomiesBlockFactory::getInstance()->get("customies:ruby_block");
```

Registering a block automatically registers its item form, so it can be held and placed.

### Rotatable / permutable block

```php
use customiesdevs\customies\block\permutations\Permutable;
use customiesdevs\customies\block\permutations\RotatableTrait;

class Chair extends Solid implements BlockComponents, Permutable{
	use BlockComponentsTrait;
	use RotatableTrait;
	// ...
}
```

`RotatableTrait` stores the facing in the block metadata; `getFacing()` returns a `Vector3::SIDE_*` constant. For your
own properties, implement `Permutable` yourself and use
`Permutations::toMeta($this)` / `Permutations::fromMeta($this, $meta)` to convert between the property values and the
block metadata.

### Custom entity

```php
use customiesdevs\customies\entity\CustomiesEntityFactory;
use customiesdevs\customies\entity\CustomiesEntityTrait;
use pocketmine\entity\Entity;

class Cow extends Entity{
	use CustomiesEntityTrait;

	public const IDENTIFIER = "customies:cow";
	public const NETWORK_ID = -1;

	public $width = 0.9;
	public $height = 1.4;
}

// in onEnable():
CustomiesEntityFactory::getInstance()->registerEntity(Cow::class, Cow::IDENTIFIER, "minecraft:cow");
```

The third argument is an optional *behaviour identifier*: the vanilla entity whose client-side behaviour the custom
entity should borrow.

## Differences from upstream Customies

| Upstream (PM5) | This port |
| --- | --- |
| `registerBlock(Closure(int) : Block, string, ?CreativeInventoryInfo, ?Closure $serializer, ?Closure $deserializer)` | `registerBlock(Closure(int) : Block, string, ?CreativeInventoryInfo)` — PocketMine-MP 3 has no block state serializers, blocks are stored as ID + metadata |
| `Permutable::serializeState()` / `deserializeState()` | removed; the permutation index *is* the block metadata |
| `Model` / `CreativeInventoryInfo` model data | folded in to the block components, same as upstream 1.4.0 |
| `CacheableNbt`, `BlockStateData`, `StringToItemParser`, `GlobalBlockStateHandlers` | replaced by `CompoundTag`, `BlockFactory`, `ItemFactory`, `RuntimeBlockMapping` |
| async workers receive block closures | async workers receive the serialized palette instead — closures cannot be shared between threads on this API version, and the workers only need the runtime ID mappings |
| unlimited block IDs | 0-255 legacy IDs, see [Limits](#limits-you-need-to-know-about) |

## Testing

An integration test that exercises the whole registration path — block palette sorting, legacy/runtime mappings, the
item registry, the creative inventory, chunk encoding, the ID cache and the async worker payload — ships with the
plugin. Run it from the server root after `composer install`:

```
php plugins/Customies/tests/integration.php
```

It needs neither a running server nor pthreads.

## Credits

Original plugin by [CustomiesDevs](https://github.com/CustomiesDevs/Customies) — DenielWorld, TwistedAsylumMC,
JackNoordhuis, Unickorn and abimek. This is a port of that work to the BetterAltay API.
