<?php

/**
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author       PresentKim (debe3721@gmail.com)
 * @link         https://github.com/PresentKim
 * @license      https://www.gnu.org/licenses/lgpl-3.0 LGPL-3.0 License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpUnused
 */

declare(strict_types=1);

namespace kim\present\silkpickblock;

use kim\present\libmultilingual\traits\MultilingualPluginTrait;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerBlockPickEvent;
use pocketmine\item\ItemBlock;
use pocketmine\plugin\PluginBase;
use pocketmine\world\sound\ClickSound;

use function count;
use function is_dir;
use function rmdir;
use function scandir;

final class Main extends PluginBase implements Listener{
    use MultilingualPluginTrait;

    /** Permission to copy the tile data of the picked block in creative mode */
    public const PERMISSION_NBT = "silkpickblock.nbt";

    protected function onEnable() : void{
        /**
         * This is a plugin that does not use data folders.
         * Delete the unnecessary data folder of this plugin for users.
         */
        $dataFolder = $this->getDataFolder();
        if(is_dir($dataFolder)){
            $entries = scandir($dataFolder);
            if($entries !== false && count($entries) <= 2){
                @rmdir($dataFolder);
            }
        }

        $this->getServer()->getPluginManager()->registerEvents($this, $this);
    }

    /**
     * @handleCancelled
     * @priority LOWEST
     */
    public function onPlayerBlockPickEvent(PlayerBlockPickEvent $event) : void{
        $player = $event->getPlayer();
        if(!$player->isSneaking()){
            return;
        }

        $inventory = $player->getInventory();
        $block = $event->getBlock();

        /**
         * Find the appropriate pick item
         * If it failed, return without further action
         */
        // Create a new ItemBlock instance based on the provided block
        $pickItem = new ItemBlock($block);
        if($player->hasFiniteResources()){
            $pickSlot = $inventory->first($pickItem);

            // If the pick item is not found in the inventory, try finding the default pick item
            if($pickSlot === -1){
                $pickItem = $block->getPickedItem();
                $pickSlot = $inventory->first($pickItem);
            }

            // If the pick item is still not found in the inventory, return without further action
            if($pickSlot === -1){
                return;
            }
        }else{
            $copiedTileData = false;

            /**
             * Copy the tile data (chest contents, sign text, ...) only when the client asked for it (Ctrl + pick block)
             * and the player is allowed to, like the vanilla pick block. The server puts it on the result item then.
             */
            $tileData = $event->getResultItem()->getCustomBlockData();
            if($tileData !== null && $player->hasPermission(self::PERMISSION_NBT)){
                $pickItem->setCustomBlockData($tileData);
                $pickItem->setLore(["+(DATA)"]);
                $copiedTileData = true;
            }

            // If player doesn't have pick item, give item to players
            $pickSlot = $inventory->first($pickItem);
            if($pickSlot === -1){
                $firstEmpty = $inventory->firstEmpty();
                if($firstEmpty === -1){
                    $pickSlot = $inventory->getHeldItemIndex();
                }else{
                    $pickSlot = $firstEmpty;
                }
                $inventory->setItem($pickSlot, $pickItem);

                // Let the player know that the tile data came along
                if($copiedTileData){
                    $player->sendActionBarMessage($this->translate("silkpickblock.copied", [], $player));
                    $player->getWorld()->addSound($player->getPosition(), new ClickSound(), [$player]);
                }
            }
        }

        /**
         * Move the pick item to the appropriate slot in the player's inventory
         * If the pick item is in the hotbar, update the hotbar index to the item's slot.
         * Otherwise, swap the current hotbar item with the pick item.
         */
        if($pickSlot < $inventory->getHotbarSize()){
            $inventory->setHeldItemIndex($pickSlot);
        }else{
            $inventory->swap($inventory->getHeldItemIndex(), $pickSlot);
        }

        $event->cancel();
    }
}
