<?php
declare(strict_types=1);

namespace customiesdevs\customies\entity;

use pocketmine\network\mcpe\protocol\AddActorPacket;
use pocketmine\network\mcpe\protocol\types\EntityLink;
use pocketmine\Player;
use function array_map;

/**
 * Makes an entity spawn client-side using its custom identifier instead of a vanilla one.
 *
 * The class using this trait has to define a public const IDENTIFIER holding the same identifier it was registered with
 * in {@link CustomiesEntityFactory::registerEntity()}.
 */
trait CustomiesEntityTrait{

	protected function sendSpawnPacket(Player $player) : void{
		$pk = new AddActorPacket();
		$pk->entityRuntimeId = $this->getId();
		$pk->type = static::IDENTIFIER;
		$pk->position = $this->asVector3();
		$pk->motion = $this->getMotion();
		$pk->yaw = $this->yaw;
		$pk->headYaw = $this->headYaw ?? $this->yaw;
		$pk->bodyYaw = $this->yaw;
		$pk->pitch = $this->pitch;
		$pk->attributes = $this->attributeMap->getAll();
		$pk->metadata = $this->propertyManager->getAll();

		if(!empty($this->passengers)){
			foreach($this->getPassengers() as $passenger){
				$passenger->spawnTo($player);
			}

			$pk->links = array_map(function(int $entityId) : EntityLink{
				return new EntityLink($this->getId(), $entityId, EntityLink::TYPE_RIDER, true, false, 0);
			}, $this->passengers);
		}

		$player->sendDataPacket($pk);
	}
}
