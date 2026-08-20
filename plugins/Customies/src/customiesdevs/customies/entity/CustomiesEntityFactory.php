<?php
declare(strict_types=1);

namespace customiesdevs\customies\entity;

use InvalidArgumentException;
use pocketmine\entity\Entity;
use pocketmine\nbt\NetworkLittleEndianNBTStream;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\utils\SingletonTrait;
use function file_get_contents;
use function is_a;
use const pocketmine\RESOURCE_PATH;

final class CustomiesEntityFactory{
	use SingletonTrait;

	/** @var string[] */
	private array $identifiers = [];
	private ?string $cachedIdentifiersNbt = null;

	/**
	 * Registers an entity to the entity factory and all the required mappings. An optional behaviour identifier can be
	 * provided if the entity should behave like a vanilla entity client-side.
	 *
	 * The entity class has to use {@link CustomiesEntityTrait} (or override sendSpawnPacket() itself) so the client is
	 * told which identifier to spawn.
	 *
	 * @phpstan-param class-string<Entity> $className
	 * @param string[]                     $saveNames
	 */
	public function registerEntity(string $className, string $identifier, string $behaviourId = "", array $saveNames = []) : void{
		if(!is_a($className, Entity::class, true)){
			throw new InvalidArgumentException($className . " is not an Entity");
		}
		if($saveNames === []){
			$saveNames = [$identifier];
		}
		Entity::registerEntity($className, true, $saveNames);
		$this->identifiers[$identifier] = $behaviourId;
		$this->cachedIdentifiersNbt = null;
	}

	/**
	 * Returns whether any custom entity has been registered.
	 */
	public function hasCustomEntities() : bool{
		return $this->identifiers !== [];
	}

	/**
	 * Returns the encoded identifier list sent in the AvailableActorIdentifiersPacket, with every custom entity added to
	 * the vanilla list.
	 */
	public function getIdentifiersNbt() : string{
		if($this->cachedIdentifiersNbt !== null){
			return $this->cachedIdentifiersNbt;
		}
		$stream = new NetworkLittleEndianNBTStream();
		$root = $stream->read(file_get_contents(RESOURCE_PATH . '/vanilla/entity_identifiers.nbt'));
		if(!$root instanceof CompoundTag){
			throw new InvalidArgumentException("Unexpected root tag type in entity_identifiers.nbt");
		}
		$list = $root->getListTag("idlist");
		if($list === null){
			$list = new ListTag("idlist");
			$root->setTag($list);
		}
		foreach($this->identifiers as $identifier => $behaviourId){
			$list->push(new CompoundTag("", [
				new StringTag("id", $identifier),
				new StringTag("bid", $behaviourId)
			]));
		}
		return $this->cachedIdentifiersNbt = $stream->write($root);
	}
}
