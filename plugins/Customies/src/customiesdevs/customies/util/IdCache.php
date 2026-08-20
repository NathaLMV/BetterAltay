<?php
declare(strict_types=1);

namespace customiesdevs\customies\util;

use RuntimeException;
use function file_get_contents;
use function file_put_contents;
use function is_array;
use function is_dir;
use function is_int;
use function json_decode;
use function json_encode;
use function mkdir;
use function dirname;
use const JSON_PRETTY_PRINT;

/**
 * Persists the numeric IDs that were handed out to custom blocks and items.
 *
 * BetterAltay stores blocks in worlds by their legacy ID and metadata, so a custom block has to keep the same ID across
 * restarts; otherwise every block already placed in a world would silently turn in to a different one.
 */
final class IdCache{

	private string $path;
	/** @var int[] */
	private array $blocks = [];
	/** @var int[] */
	private array $items = [];

	public function __construct(string $path){
		$this->path = $path;
		$this->load();
	}

	private function load() : void{
		$raw = @file_get_contents($this->path);
		if($raw === false){
			return;
		}
		$decoded = json_decode($raw, true);
		if(!is_array($decoded)){
			throw new RuntimeException("Corrupted ID cache at " . $this->path . ", delete the file to regenerate it");
		}
		foreach(($decoded["blocks"] ?? []) as $identifier => $id){
			if(is_int($id)){
				$this->blocks[(string) $identifier] = $id;
			}
		}
		foreach(($decoded["items"] ?? []) as $identifier => $id){
			if(is_int($id)){
				$this->items[(string) $identifier] = $id;
			}
		}
	}

	public function getBlockId(string $identifier) : ?int{
		return $this->blocks[$identifier] ?? null;
	}

	public function getItemId(string $identifier) : ?int{
		return $this->items[$identifier] ?? null;
	}

	/**
	 * @return int[]
	 */
	public function getBlockIds() : array{
		return $this->blocks;
	}

	/**
	 * @return int[]
	 */
	public function getItemIds() : array{
		return $this->items;
	}

	public function setBlockId(string $identifier, int $id) : void{
		$this->blocks[$identifier] = $id;
		$this->save();
	}

	public function setItemId(string $identifier, int $id) : void{
		$this->items[$identifier] = $id;
		$this->save();
	}

	public function save() : void{
		$directory = dirname($this->path);
		if(!is_dir($directory)){
			@mkdir($directory, 0777, true);
		}
		file_put_contents($this->path, json_encode([
			"blocks" => $this->blocks,
			"items" => $this->items
		], JSON_PRETTY_PRINT));
	}
}
