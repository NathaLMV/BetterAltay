<?php
declare(strict_types=1);

namespace customiesdevs\customies;

use customiesdevs\customies\block\CustomiesBlockFactory;
use customiesdevs\customies\entity\CustomiesEntityFactory;
use pocketmine\event\Listener;
use pocketmine\event\server\DataPacketSendEvent;
use pocketmine\network\mcpe\protocol\AvailableActorIdentifiersPacket;
use pocketmine\network\mcpe\protocol\ResourcePackStackPacket;
use pocketmine\network\mcpe\protocol\StartGamePacket;
use pocketmine\network\mcpe\protocol\types\BlockPaletteEntry;
use pocketmine\network\mcpe\protocol\types\Experiments;
use function count;

final class CustomiesListener implements Listener{

	/** @var BlockPaletteEntry[] */
	private array $cachedBlockPalette = [];
	private Experiments $experiments;

	public function __construct(){
		$this->experiments = new Experiments([
			//"data_driven_items" is required for custom blocks to render in-game. With this disabled they are shown as
			//the UPDATE texture block.
			"data_driven_items" => true
		], true);
	}

	public function onDataPacketSend(DataPacketSendEvent $event) : void{
		$packet = $event->getPacket();
		if($packet instanceof StartGamePacket){
			if(count($this->cachedBlockPalette) === 0){
				//Wait for the data to be needed before it is cached, so every block can be registered first.
				$this->cachedBlockPalette = CustomiesBlockFactory::getInstance()->getBlockPaletteEntries();
			}
			$packet->experiments = $this->experiments;
			$packet->blockPalette = $this->cachedBlockPalette;
		}elseif($packet instanceof ResourcePackStackPacket){
			$packet->experiments = $this->experiments;
		}elseif($packet instanceof AvailableActorIdentifiersPacket){
			$factory = CustomiesEntityFactory::getInstance();
			if($factory->hasCustomEntities()){
				$packet->namedtag = $factory->getIdentifiersNbt();
			}
		}
	}
}
