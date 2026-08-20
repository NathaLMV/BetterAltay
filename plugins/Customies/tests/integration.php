<?php

/**
 * Integration test for the BetterAltay port of Customies.
 *
 * It registers a plain block, a permutable block and a component based item through the public API and then checks the
 * block palette, the legacy <-> runtime mappings, the item registry, the creative inventory, the chunk encoding, the ID
 * cache and the payload sent to async workers.
 *
 * Run it from the server root with:
 *
 *     php plugins/Customies/tests/integration.php
 *
 * It only needs `composer install`; no server, no pthreads and no world are involved.
 */

declare(strict_types=1);

use customiesdevs\customies\block\BlockComponents;
use customiesdevs\customies\block\BlockComponentsTrait;
use customiesdevs\customies\block\BlockPalette;
use customiesdevs\customies\block\CustomiesBlockFactory;
use customiesdevs\customies\block\permutations\Permutable;
use customiesdevs\customies\block\permutations\RotatableTrait;
use customiesdevs\customies\item\component\DurabilityComponent;
use customiesdevs\customies\item\CreativeInventoryInfo;
use customiesdevs\customies\item\CustomiesItemFactory;
use customiesdevs\customies\item\ItemComponents;
use customiesdevs\customies\item\ItemComponentsTrait;
use customiesdevs\customies\util\IdCache;
use pocketmine\block\BlockFactory;
use pocketmine\block\Solid;
use pocketmine\item\Item;
use pocketmine\item\ItemFactory;
use pocketmine\level\format\SubChunk;
use pocketmine\nbt\NetworkLittleEndianNBTStream;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\convert\ItemTranslator;
use pocketmine\network\mcpe\convert\ItemTypeDictionary;
use pocketmine\network\mcpe\convert\RuntimeBlockMapping;
use pocketmine\network\mcpe\mapper\CreativeItemMapper;
use pocketmine\network\mcpe\NetworkBinaryStream;

$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';
spl_autoload_register(static function(string $class) use ($root) : void{
	$prefix = 'customiesdevs\\customies\\';
	if(strncmp($class, $prefix, strlen($prefix)) === 0){
		$file = $root . '/plugins/Customies/src/customiesdevs/customies/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
		if(is_file($file)){
			require $file;
		}
	}
});

final class TestRubyBlock extends Solid implements BlockComponents{
	use BlockComponentsTrait;

	public function __construct(int $id, int $meta = 0){
		parent::__construct($id, $meta, "Ruby Block");
		$this->initComponent("ruby_block");
	}

	public function getHardness() : float{ return 3.0; }
}

final class TestChair extends Solid implements BlockComponents, Permutable{
	use BlockComponentsTrait;
	use RotatableTrait;

	public function __construct(int $id, int $meta = 0){
		parent::__construct($id, $meta, "Chair");
		$this->initComponent("chair");
	}

	public function getHardness() : float{ return 1.0; }
}

final class TestWrench extends Item implements ItemComponents{
	use ItemComponentsTrait;

	public function __construct(int $id){
		parent::__construct($id, 0, "Wrench");
		$this->initComponent("wrench");
		$this->addComponent(new DurabilityComponent(250));
	}

	public function getMaxStackSize() : int{ return 1; }
}

$failures = 0;
function check(string $name, bool $ok, string $extra = "") : void{
	global $failures;
	if(!$ok){
		$failures++;
	}
	echo ($ok ? "  PASS  " : "  FAIL  ") . $name . ($extra !== "" ? "  [" . $extra . "]" : "") . PHP_EOL;
}

$phase = $argv[1] ?? "main";
$statePath = $argv[2] ?? (sys_get_temp_dir() . '/customies-integration-' . getmypid());

/**
 * Registers the test content. Shared by every phase so each one starts from a clean process.
 */
function registerTestContent(string $cachePath) : void{
	BlockFactory::init();
	ItemFactory::init();
	RuntimeBlockMapping::init();

	$cache = new IdCache($cachePath);
	CustomiesBlockFactory::getInstance()->setCache($cache);
	CustomiesItemFactory::getInstance()->setCache($cache);

	CustomiesBlockFactory::getInstance()->registerBlock(
		static fn(int $id) => new TestRubyBlock($id),
		"customies:ruby_block",
		new CreativeInventoryInfo(CreativeInventoryInfo::CATEGORY_CONSTRUCTION, CreativeInventoryInfo::GROUP_STONE)
	);
	CustomiesBlockFactory::getInstance()->registerBlock(
		static fn(int $id) => new TestChair($id),
		"customies:chair",
		new CreativeInventoryInfo(CreativeInventoryInfo::CATEGORY_CONSTRUCTION, "itemGroup.name.customies")
	);
	CustomiesItemFactory::getInstance()->registerItem(
		static fn(int $id) => new TestWrench($id),
		"customies:wrench",
		new CreativeInventoryInfo(CreativeInventoryInfo::CATEGORY_EQUIPMENT, CreativeInventoryInfo::GROUP_PICKAXE)
	);
}

if($phase === "restart"){
	// A second server start has to hand out the same IDs and build the same palette.
	$expected = json_decode(file_get_contents($statePath . '.expected'), true);
	registerTestContent($statePath . '.json');
	$rubyId = CustomiesBlockFactory::getInstance()->getBlockId("customies:ruby_block");
	$chairId = CustomiesBlockFactory::getInstance()->getBlockId("customies:chair");
	check("cached block IDs are reused after a restart", $rubyId === $expected["ruby"] && $chairId === $expected["chair"], $rubyId . "/" . $chairId);
	check("cached item ID is reused after a restart", CustomiesItemFactory::getInstance()->getItemId("customies:wrench") === $expected["wrench"]);
	check("runtime IDs are identical after a restart",
		RuntimeBlockMapping::toStaticRuntimeId($rubyId, 0) === $expected["rubyRuntime"]
		&& RuntimeBlockMapping::toStaticRuntimeId($chairId, 3) === $expected["chairRuntime"]);
	exit($failures === 0 ? 0 : 1);
}

if($phase === "worker"){
	// This mirrors AsyncRegisterBlocksTask::onRun(); the task itself extends Threaded, which needs pthreads.
	$expected = json_decode(file_get_contents($statePath . '.expected'), true);
	RuntimeBlockMapping::init();
	$palette = BlockPalette::getInstance();
	foreach(json_decode(file_get_contents($statePath . '.worker'), true) as $entry){
		$state = (new NetworkLittleEndianNBTStream())->read(base64_decode($entry["nbt"], true));
		if($state instanceof CompoundTag){
			$palette->insertState($state, $entry["legacy"] >> 4, $entry["legacy"] & 0xf);
		}
	}
	$palette->sortIfDirty();
	check("worker rebuilds the same runtime ID for the plain block", RuntimeBlockMapping::toStaticRuntimeId($expected["ruby"], 0) === $expected["rubyRuntime"]);
	check("worker rebuilds the same runtime ID for the permutation", RuntimeBlockMapping::toStaticRuntimeId($expected["chair"], 3) === $expected["chairRuntime"]);
	check("worker uses the paletted chunk format too", RuntimeBlockMapping::hasCustomStates());
	check("vanilla mappings are intact in the worker", RuntimeBlockMapping::getBedrockKnownStates()[RuntimeBlockMapping::toStaticRuntimeId(1, 0)]->getString("name") === "minecraft:stone");
	exit($failures === 0 ? 0 : 1);
}

// ---------------------------------------------------------------------------------------------------------------
// Main phase
// ---------------------------------------------------------------------------------------------------------------
foreach(glob($statePath . '*') as $stale){
	@unlink($stale);
}

BlockFactory::init();
$freeIds = [];
for($id = 0; $id < 256; $id++){
	if(!BlockFactory::isRegistered($id)){
		$freeIds[] = $id;
	}
}
RuntimeBlockMapping::init();
$vanillaLegacyMap = RuntimeBlockMapping::getLegacyToRuntimeMap();
$vanillaNames = [];
foreach($vanillaLegacyMap as $legacy => $runtimeId){
	$vanillaNames[$legacy] = RuntimeBlockMapping::getBedrockKnownStates()[$runtimeId]->getString("name");
}
$vanillaStateCount = count(RuntimeBlockMapping::getBedrockKnownStates());
$vanillaItemCount = count(ItemTypeDictionary::getInstance()->getEntries());
$unmappedFreeIds = 0;
foreach($freeIds as $id){
	if(!isset($vanillaLegacyMap[$id << 4])){
		$unmappedFreeIds++;
	}
}
echo "free legacy block IDs: " . count($freeIds) . " (" . $unmappedFreeIds . " of them unused by vanilla too)" . PHP_EOL;
echo "vanilla block states: " . $vanillaStateCount . ", vanilla item types: " . $vanillaItemCount . PHP_EOL;

check("hasCustomStates() is false before anything is registered", !RuntimeBlockMapping::hasCustomStates());
check("legacy chunk format is used before anything is registered",
	(new SubChunk(str_repeat("\x00", 4096), str_repeat("\x00", 2048)))->networkSerialize() === "\x00" . str_repeat("\x00", 6144));

registerTestContent($statePath . '.json');

$rubyId = CustomiesBlockFactory::getInstance()->getBlockId("customies:ruby_block");
$chairId = CustomiesBlockFactory::getInstance()->getBlockId("customies:chair");
$wrenchId = CustomiesItemFactory::getInstance()->getItemId("customies:wrench");
echo "assigned IDs: ruby_block=" . $rubyId . " chair=" . $chairId . " wrench=" . $wrenchId . PHP_EOL;

check("block IDs come from the free list", in_array($rubyId, $freeIds, true) && in_array($chairId, $freeIds, true));
check("assigned IDs have no vanilla mapping to clobber", !isset($vanillaNames[$rubyId << 4]) && !isset($vanillaNames[$chairId << 4]));
check("custom item IDs start at 10000", $wrenchId === 10000);
check("get() returns the registered block", CustomiesBlockFactory::getInstance()->get("customies:ruby_block") instanceof TestRubyBlock);
check("BlockFactory returns the registered block", BlockFactory::get($rubyId) instanceof TestRubyBlock);
check("get() returns the registered item with the right count", CustomiesItemFactory::getInstance()->get("customies:wrench", 3)->getCount() === 3);

$states = RuntimeBlockMapping::getBedrockKnownStates();
check("hasCustomStates() is true afterwards", RuntimeBlockMapping::hasCustomStates());
check("the palette grew by exactly 5 states", count($states) === $vanillaStateCount + 5);
check("the plain block resolves to its own state", $states[RuntimeBlockMapping::toStaticRuntimeId($rubyId, 0)]->getString("name") === "customies:ruby_block");
check("an out of range metadata falls back to the first state", $states[RuntimeBlockMapping::toStaticRuntimeId($rubyId, 9)]->getString("name") === "customies:ruby_block");

$permutationsOk = true;
foreach([0 => 2, 1 => 3, 2 => 4, 3 => 5] as $meta => $rotation){
	$state = $states[RuntimeBlockMapping::toStaticRuntimeId($chairId, $meta)];
	$permutationsOk = $permutationsOk
		&& $state->getString("name") === "customies:chair"
		&& $state->getCompoundTag("states")->getInt("customies:rotation") === $rotation;
}
check("every permutation is mapped to its own metadata value", $permutationsOk);
check("fromStaticRuntimeId round-trips for a custom block", RuntimeBlockMapping::fromStaticRuntimeId(RuntimeBlockMapping::toStaticRuntimeId($chairId, 2)) === [$chairId, 2]);

$broken = [];
foreach($vanillaNames as $legacy => $name){
	$now = $states[RuntimeBlockMapping::toStaticRuntimeId($legacy >> 4, $legacy & 0xf)]->getString("name");
	if($now !== $name){
		$broken[$legacy] = $name . " -> " . $now;
	}
}
check("all " . count($vanillaNames) . " vanilla legacy mappings still resolve to the same block", $broken === [], count($broken) . " broken");

$skullOk = RuntimeBlockMapping::getSkullMapping() !== [];
foreach(RuntimeBlockMapping::getSkullMapping() as $name => $facings){
	foreach($facings as $runtimeId){
		$skullOk = $skullOk && $states[$runtimeId]->getString("name") === $name;
	}
}
check("the skull mapping was remapped as well", $skullOk);

check("the item registry knows the custom item", ItemTypeDictionary::getInstance()->fromStringId("customies:wrench") === $wrenchId);
check("the item registry knows the custom block item", ItemTypeDictionary::getInstance()->fromStringId("customies:ruby_block") === 20000 + $rubyId);
check("the item registry gained 3 entries", count(ItemTypeDictionary::getInstance()->getEntries()) === $vanillaItemCount + 3);
check("the translator maps the custom item", ItemTranslator::getInstance()->toNetworkId($wrenchId, 0) === [$wrenchId, 0]);
check("the translator maps the custom block item", ItemTranslator::getInstance()->toNetworkId($rubyId, 0) === [20000 + $rubyId, 0]);
check("the translator maps the custom block item back", ItemTranslator::getInstance()->fromNetworkId(20000 + $rubyId, 0) === [$rubyId, 0]);

$entries = CustomiesBlockFactory::getInstance()->getBlockPaletteEntries();
check("both blocks produced a palette entry", count($entries) === 2);
$byName = [];
foreach($entries as $index => $entry){
	$byName[$entry->getName()] = [$index, $entry->getStates()];
}
[$rubyIndex, $rubyTag] = $byName["customies:ruby_block"];
check("block_id follows the palette entry order", $rubyTag->getCompoundTag("vanilla_block_data")->getInt("block_id") === 10000 + $rubyIndex);
$components = $rubyTag->getCompoundTag("components");
check("the default components were built from the block properties", $components !== null
	&& $components->getCompoundTag("minecraft:geometry")->getString("identifier") === "minecraft:geometry.full_block"
	&& $components->getCompoundTag("minecraft:display_name")->getString("value") === "Ruby Block"
	&& abs($components->getCompoundTag("minecraft:destructible_by_mining")->getFloat("value") - 3.0) < 0.001
	&& $components->getCompoundTag("minecraft:material_instances")->getCompoundTag("materials")->getCompoundTag("*")->getString("texture") === "ruby_block");
check("menu_category and molangVersion are set", $rubyTag->getCompoundTag("menu_category")->getString("category") === "construction" && $rubyTag->getInt("molangVersion") === 1);

[, $chairTag] = $byName["customies:chair"];
check("the permutable block exposes its properties and permutations",
	$chairTag->getListTag("properties") !== null && $chairTag->getListTag("properties")->getCount() === 1
	&& $chairTag->getListTag("permutations") !== null && $chairTag->getListTag("permutations")->getCount() === 4
	&& $chairTag->getCompoundTag("components")->getCompoundTag("minecraft:on_player_placing") !== null);

$paletteEncodes = true;
foreach($entries as $entry){
	$encoded = (new NetworkLittleEndianNBTStream())->write($entry->getStates());
	$paletteEncodes = $paletteEncodes && is_string($encoded) && (new NetworkLittleEndianNBTStream())->read($encoded) instanceof CompoundTag;
}
check("the palette entries encode as network NBT", $paletteEncodes);

$itemEntries = [];
foreach(ItemTypeDictionary::getInstance()->getEntries() as $entry){
	$itemEntries[$entry->getStringId()] = $entry;
}
$wrenchEntry = $itemEntries["customies:wrench"];
$wrenchNbt = $wrenchEntry->getItemComponentData();
check("the custom item is component based", $wrenchEntry->isComponentBased() && $wrenchEntry->getItemVersion() === 1);
check("components and item properties are split correctly",
	$wrenchNbt->getString("name") === "customies:wrench"
	&& $wrenchNbt->getInt("id") === $wrenchId
	&& $wrenchNbt->getCompoundTag("components")->getCompoundTag("minecraft:durability")->getInt("max_durability") === 250
	&& $wrenchNbt->getCompoundTag("components")->getCompoundTag("item_properties")->getInt("max_stack_size") === 1
	&& $wrenchNbt->getCompoundTag("components")->getCompoundTag("item_properties")->getInt("creative_category") === 3);
check("the item component NBT encodes as network NBT", is_string((new NetworkLittleEndianNBTStream())->write($wrenchNbt)));

$creativeIds = [];
foreach(Item::getCreativeItems() as $item){
	$creativeIds[$item->getId()] = true;
}
check("the custom block is in the creative inventory", isset($creativeIds[$rubyId]));
check("the custom item is in the creative inventory", isset($creativeIds[$wrenchId]));
$groupNames = [];
foreach(CreativeItemMapper::getInstance()->getGroups() as $group){
	$groupNames[] = $group->getCategoryName();
}
check("a missing creative group is created on the fly", in_array("itemGroup.name.customies", $groupNames, true));

$stackOk = true;
foreach([
	CustomiesItemFactory::getInstance()->get("customies:wrench"),
	CustomiesItemFactory::getInstance()->get("customies:ruby_block", 5),
	CustomiesItemFactory::getInstance()->get("customies:chair")->setDamage(3)
] as $item){
	$out = new NetworkBinaryStream();
	$out->putItemStackWithoutStackId($item);
	$decoded = (new NetworkBinaryStream($out->getBuffer()))->getItemStackWithoutStackId();
	$stackOk = $stackOk && $decoded->getId() === $item->getId() && $decoded->getDamage() === $item->getDamage() && $decoded->getCount() === $item->getCount();
}
check("custom item stacks survive a network round-trip", $stackOk);

$ids = str_repeat("\x00", 4096);
$data = str_repeat("\x00", 2048);
$put = static function(int $x, int $y, int $z, int $id, int $meta) use (&$ids, &$data) : void{
	$index = ($x << 8) | ($z << 4) | $y;
	$ids[$index] = chr($id);
	$shift = ($y & 1) << 2;
	$data[$index >> 1] = chr((ord($data[$index >> 1]) & ~(0xf << $shift)) | (($meta & 0xf) << $shift));
};
$put(0, 0, 0, 1, 0);
$put(1, 2, 3, $rubyId, 0);
$put(5, 6, 7, $chairId, 3);

$encoded = (new SubChunk($ids, $data))->networkSerialize();
$offset = 0;
$version = ord($encoded[$offset++]);
$layers = ord($encoded[$offset++]);
$header = ord($encoded[$offset++]);
$bits = $header >> 1;
$blocksPerWord = intdiv(32, $bits);
$indexes = [];
while(count($indexes) < 4096){
	$word = unpack("V", substr($encoded, $offset, 4))[1];
	$offset += 4;
	for($i = 0; $i < $blocksPerWord && count($indexes) < 4096; $i++){
		$indexes[] = ($word >> ($bits * $i)) & ((1 << $bits) - 1);
	}
}
$readVarInt = static function() use ($encoded, &$offset) : int{
	$result = 0;
	$shift = 0;
	while(true){
		$byte = ord($encoded[$offset++]);
		$result |= ($byte & 0x7f) << $shift;
		if(($byte & 0x80) === 0){
			break;
		}
		$shift += 7;
	}
	return ($result >> 1) ^ -($result & 1);
};
$paletteSize = $readVarInt();
$chunkPalette = [];
for($i = 0; $i < $paletteSize; $i++){
	$chunkPalette[] = $readVarInt();
}
$blockAt = static fn(int $x, int $y, int $z) : CompoundTag => $states[$chunkPalette[$indexes[($x << 8) | ($z << 4) | $y]]];

check("the chunk uses the paletted format once custom blocks exist", $version === 8 && $layers === 1 && ($header & 1) === 1);
check("the whole subchunk buffer was consumed", $offset === strlen($encoded));
check("air survives the chunk round-trip", $blockAt(15, 15, 15)->getString("name") === "minecraft:air");
check("stone survives the chunk round-trip", $blockAt(0, 0, 0)->getString("name") === "minecraft:stone");
check("the custom block survives the chunk round-trip", $blockAt(1, 2, 3)->getString("name") === "customies:ruby_block");
check("the permutation survives the chunk round-trip", $blockAt(5, 6, 7)->getString("name") === "customies:chair"
	&& $blockAt(5, 6, 7)->getCompoundTag("states")->getInt("customies:rotation") === 5);

// Hand the state over to the phases which need a fresh process.
file_put_contents($statePath . '.expected', json_encode([
	"ruby" => $rubyId,
	"chair" => $chairId,
	"wrench" => $wrenchId,
	"rubyRuntime" => RuntimeBlockMapping::toStaticRuntimeId($rubyId, 0),
	"chairRuntime" => RuntimeBlockMapping::toStaticRuntimeId($chairId, 3)
]));
$workerStates = new ReflectionProperty(CustomiesBlockFactory::class, "workerStates");
$workerStates->setAccessible(true);
file_put_contents($statePath . '.worker', json_encode($workerStates->getValue(CustomiesBlockFactory::getInstance())));

foreach(["restart", "worker"] as $subPhase){
	$exitCode = 0;
	passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg($subPhase) . ' ' . escapeshellarg($statePath), $exitCode);
	if($exitCode !== 0){
		$failures++;
	}
}

foreach(glob($statePath . '*') as $stale){
	@unlink($stale);
}

echo PHP_EOL . ($failures === 0 ? "ALL CHECKS PASSED" : $failures . " CHECK(S) FAILED") . PHP_EOL;
exit($failures === 0 ? 0 : 1);
