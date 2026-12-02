<?php

/**
 *
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the MIT License. see <https://opensource.org/licenses/MIT>.
 *
 * @author       PresentKim (debe3721@gmail.com)
 * @link         https://github.com/PresentKim
 * @license      https://opensource.org/licenses/MIT MIT License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpUnused
 */

declare(strict_types=1);

namespace kim\present\utils\closureform;

use pocketmine\form\Form;
use pocketmine\form\FormValidationException;
use pocketmine\player\Player;

use function get_debug_type;
use function is_bool;

/**
 * A modal form with two buttons: confirm and cancel.
 */
class BaseConfirmForm implements Form{

    /** Color code put in front of the confirm text of a dangerous action */
    public const DANGER_COLOR = "§c";

    /**
     * @param string                                 $title
     * @param string                                 $content
     * @param string                                 $confirmText Text of the confirm button (the first one)
     * @param string                                 $cancelText  Text of the cancel button (the second one)
     * @param \Closure                               $onConfirm   Called with the player when the confirm button was pressed
     * @param \Closure|null                          $onCancel    Called with the player when the cancel button was pressed
     *                                                            or the form was closed
     * @param bool                                   $dangerous   Colors the confirm text red to mark a risky action
     *
     * @phpstan-param \Closure(Player) : void        $onConfirm
     * @phpstan-param \Closure(Player) : void|null   $onCancel
     */
    public function __construct(
        private string $title,
        private string $content,
        private string $confirmText,
        private string $cancelText,
        private \Closure $onConfirm,
        private \Closure|null $onCancel = null,
        private bool $dangerous = false
    ){}

    /**
     * Creates a confirm form.
     *
     * @param string                                 $title
     * @param string                                 $content
     * @param string                                 $confirmText
     * @param string                                 $cancelText
     * @param \Closure                               $onConfirm   Called with the player when confirmed
     * @param \Closure|null                          $onCancel    Called with the player when cancelled or closed
     * @param bool                                   $dangerous   Colors the confirm text red
     *
     * @phpstan-param \Closure(Player) : void        $onConfirm
     * @phpstan-param \Closure(Player) : void|null   $onCancel
     */
    public static function create(
        string $title,
        string $content,
        string $confirmText,
        string $cancelText,
        \Closure $onConfirm,
        \Closure|null $onCancel = null,
        bool $dangerous = false
    ) : self{
        return new self($title, $content, $confirmText, $cancelText, $onConfirm, $onCancel, $dangerous);
    }

    public function jsonSerialize() : array{
        return [
            "type" => "modal",
            "title" => $this->title,
            "content" => $this->content,
            "button1" => ($this->dangerous ? self::DANGER_COLOR : "") . $this->confirmText,
            "button2" => $this->cancelText
        ];
    }

    public function handleResponse(Player $player, mixed $data) : void{
        if($data === null){
            $this->cancel($player);
            return;
        }
        if(!is_bool($data)){
            throw new FormValidationException("Expected bool, got " . get_debug_type($data));
        }
        if($data){
            ($this->onConfirm)($player);
        }else{
            $this->cancel($player);
        }
    }

    private function cancel(Player $player) : void{
        if($this->onCancel !== null){
            ($this->onCancel)($player);
        }
    }
}
