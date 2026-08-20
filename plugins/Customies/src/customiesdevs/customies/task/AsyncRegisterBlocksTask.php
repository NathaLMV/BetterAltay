<?php
declare(strict_types=1);

namespace customiesdevs\customies\task;

use customiesdevs\customies\block\BlockPalette;
use pocketmine\nbt\NetworkLittleEndianNBTStream;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\scheduler\AsyncTask;
use function base64_decode;
use function is_array;
use function json_decode;

/**
 * Mirrors the custom block states in to an async worker so chunk encoding uses the same runtime IDs as the main thread.
 *
 * Only the palette data is sent across; the workers never need the actual Block instances, and closures cannot be
 * shared between threads on this API version anyway.
 */
final class AsyncRegisterBlocksTask extends AsyncTask{

	private string $states;

	public function __construct(string $states){
		$this->states = $states;
	}

	public function onRun(){
		$decoded = json_decode($this->states, true);
		if(!is_array($decoded)){
			return;
		}
		$palette = BlockPalette::getInstance();
		foreach($decoded as $entry){
			$raw = base64_decode($entry["nbt"], true);
			if($raw === false){
				continue;
			}
			$state = (new NetworkLittleEndianNBTStream())->read($raw);
			if(!$state instanceof CompoundTag){
				continue;
			}
			$legacy = (int) $entry["legacy"];
			$palette->insertState($state, $legacy >> 4, $legacy & 0xf);
		}
		$palette->sortIfDirty();
	}
}
