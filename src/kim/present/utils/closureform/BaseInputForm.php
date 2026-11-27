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
use function is_array;
use function is_string;
use function trim;

/**
 * A custom form with a single input element.
 */
class BaseInputForm implements Form{

    /**
     * @param string                                 $title
     * @param string                                 $inputText   Label shown above the input
     * @param \Closure                               $onSuccess   Called with the player and the trimmed input
     * @param \Closure|null                          $onCancel    Called with the player when the form was closed
     * @param string                                 $placeholder Hint shown in the empty input
     * @param string|null                            $default     Initial text of the input
     *
     * @phpstan-param \Closure(Player, string) : void $onSuccess
     * @phpstan-param \Closure(Player) : void|null   $onCancel
     */
    public function __construct(
        private string $title,
        private string $inputText,
        private \Closure $onSuccess,
        private \Closure|null $onCancel = null,
        private string $placeholder = "",
        private string|null $default = null
    ){}

    public function jsonSerialize() : array{
        $input = ["type" => "input", "text" => $this->inputText, "placeholder" => $this->placeholder];
        if($this->default !== null){
            $input["default"] = $this->default;
        }
        return [
            "type" => "custom_form",
            "title" => $this->title,
            "content" => [$input]
        ];
    }

    public function handleResponse(Player $player, mixed $data) : void{
        if($data === null){
            if($this->onCancel !== null){
                ($this->onCancel)($player);
            }
            return;
        }
        if(!is_array($data) || !isset($data[0]) || !is_string($data[0])){
            throw new FormValidationException("Expected an array with the input text, got " . get_debug_type($data));
        }
        ($this->onSuccess)($player, trim($data[0]));
    }
}
