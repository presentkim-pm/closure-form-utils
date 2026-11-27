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

use function count;
use function get_debug_type;
use function is_int;

/**
 * A simple form with a list of buttons, each with its own handler.
 */
class BaseSelectForm implements Form{

    /** @var list<array{text: string}> */
    protected array $buttons = [];

    /** @var list<\Closure> */
    protected array $handlers = [];

    /**
     * @param string                              $title
     * @param string                              $content
     * @param \Closure[]                          $buttons button_text => button_handler
     * @param \Closure|null                       $onClose Called with the player when the form was closed
     *
     * @phpstan-param array<string, \Closure(Player, int) : void> $buttons
     * @phpstan-param \Closure(Player) : void|null $onClose
     *
     * @throws \InvalidArgumentException if a handler is not a closure
     */
    public function __construct(
        private string $title,
        private string $content,
        array $buttons,
        private \Closure|null $onClose = null
    ){
        foreach($buttons as $text => $handler){
            if(!$handler instanceof \Closure){
                throw new \InvalidArgumentException("Handler of button \"$text\" must be a Closure, got " . get_debug_type($handler));
            }
            //Array keys that look like integers are ints in PHP, but the client requires a string
            $this->buttons[] = ["text" => (string) $text];
            $this->handlers[] = $handler;
        }
    }

    public function jsonSerialize() : array{
        return [
            "type" => "form",
            "title" => $this->title,
            "content" => $this->content,
            "buttons" => $this->buttons
        ];
    }

    public function handleResponse(Player $player, mixed $data) : void{
        if($data === null){
            if($this->onClose !== null){
                ($this->onClose)($player);
            }
            return;
        }
        if(!is_int($data) || $data < 0 || $data >= count($this->handlers)){
            throw new FormValidationException("Expected a button index between 0 and " . (count($this->handlers) - 1) . ", got " . get_debug_type($data) . (is_int($data) ? " $data" : ""));
        }
        ($this->handlers[$data])($player, $data);
    }
}
