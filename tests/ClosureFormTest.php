<?php

declare(strict_types=1);

namespace kim\present\utils\closureform\tests;

use kim\present\utils\closureform\BaseConfirmForm;
use kim\present\utils\closureform\BaseInputForm;
use kim\present\utils\closureform\BaseSelectForm;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use pocketmine\form\Form;
use pocketmine\form\FormValidationException;
use pocketmine\network\mcpe\NetworkSession;
use pocketmine\player\Player;

final class ClosureFormTest extends TestCase{

    /** @var list<array{int, \JsonSerializable}> */
    private array $sent = [];

    /** A real Player (so sendForm() / onFormSubmit() are the server's own code) whose network session records forms. */
    private function createPlayer() : Player{
        $session = $this->createStub(NetworkSession::class);
        $session->method('onFormSent')->willReturnCallback(function(int $id, \JsonSerializable $form) : bool{
            $this->sent[] = [$id, $form];
            return true;
        });

        $player = (new \ReflectionClass(TestPlayer::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(Player::class, 'networkSession'))->setValue($player, $session);
        (new \ReflectionProperty(Player::class, 'logger'))->setValue($player, $this->createStub(\Logger::class));
        return $player;
    }

    /** @return array<string, mixed> */
    private function json(Form $form) : array{
        return json_decode(json_encode($form, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }

    public function testInputFormJson() : void{
        $form = new BaseInputForm("Title", "Name", static function(Player $p, string $v) : void{});
        self::assertSame([
            "type" => "custom_form",
            "title" => "Title",
            "content" => [["type" => "input", "text" => "Name", "placeholder" => ""]]
        ], $this->json($form));

        $form = new BaseInputForm("T", "Name", static function(Player $p, string $v) : void{}, null, "Steve", "Alex");
        $input = $this->json($form)["content"][0];
        self::assertSame("Steve", $input["placeholder"]);
        self::assertSame("Alex", $input["default"]);
    }

    public function testInputFormThroughPlayer() : void{
        $player = $this->createPlayer();
        $received = [];
        $form = new BaseInputForm("T", "Name", function(Player $p, string $v) use (&$received, $player) : void{
            self::assertSame($player, $p);
            $received[] = $v;
        });
        $player->sendForm($form);
        self::assertCount(1, $this->sent);
        self::assertSame($form, $this->sent[0][1]);

        self::assertTrue($player->onFormSubmit($this->sent[0][0], ["  hello  "]));
        self::assertSame(["hello"], $received);
        self::assertFalse($player->onFormSubmit($this->sent[0][0], ["again"]), "a form can only be answered once");
        self::assertSame(["hello"], $received);
    }

    public function testInputFormEmptyStringIsAValue() : void{
        $received = null;
        $form = new BaseInputForm("T", "N", function(Player $p, string $v) use (&$received) : void{ $received = $v; });
        $form->handleResponse($this->createPlayer(), [""]);
        self::assertSame("", $received);
    }

    public function testInputFormCloseCallsOnCancel() : void{
        $cancelled = 0;
        $form = new BaseInputForm(
            "T",
            "N",
            static function() : void{ self::fail("must not succeed"); },
            function(Player $p) use (&$cancelled) : void{ ++$cancelled; }
        );
        $form->handleResponse($this->createPlayer(), null);
        self::assertSame(1, $cancelled);
    }

    public function testInputFormCloseWithoutOnCancelIsSilent() : void{
        $form = new BaseInputForm("T", "N", static function() : void{ self::fail("must not succeed"); });
        $form->handleResponse($this->createPlayer(), null);
        $this->addToAssertionCount(1);
    }

    /** @return array<string, array{mixed}> */
    public static function invalidInputResponses() : array{
        return [
            "string" => ["abc"],
            "int" => [5],
            "bool" => [true],
            "empty array" => [[]],
            "int element" => [[5]],
            "null element" => [[null]],
            "array element" => [[["x"]]],
            "keyed array" => [["a" => "b"]],
        ];
    }

    #[DataProvider('invalidInputResponses')]
    public function testInputFormTamperedResponseThrowsValidationException(mixed $data) : void{
        $form = new BaseInputForm(
            "T",
            "N",
            static function() : void{ self::fail("must not succeed"); },
            static function() : void{ self::fail("must not cancel"); }
        );
        $this->expectException(FormValidationException::class);
        $form->handleResponse($this->createPlayer(), $data);
    }

    public function testConfirmFormJson() : void{
        $noop = static function(Player $p) : void{};
        self::assertSame([
            "type" => "modal",
            "title" => "Title",
            "content" => "Sure?",
            "button1" => "Yes",
            "button2" => "No"
        ], $this->json(BaseConfirmForm::create("Title", "Sure?", "Yes", "No", $noop)));

        $form = BaseConfirmForm::create("T", "C", "Delete", "No", $noop, null, true);
        self::assertSame("§cDelete", $this->json($form)["button1"]);
    }

    public function testConfirmFormThroughPlayer() : void{
        $player = $this->createPlayer();
        $calls = [];
        $form = BaseConfirmForm::create(
            "T",
            "C",
            "Yes",
            "No",
            function(Player $p) use (&$calls, $player) : void{
                self::assertSame($player, $p);
                $calls[] = "confirm";
            },
            function(Player $p) use (&$calls) : void{ $calls[] = "cancel"; }
        );
        $player->sendForm($form);
        self::assertTrue($player->onFormSubmit($this->sent[0][0], true));
        self::assertSame(["confirm"], $calls);

        $form->handleResponse($player, false);
        $form->handleResponse($player, null);
        self::assertSame(["confirm", "cancel", "cancel"], $calls);
    }

    public function testConfirmFormCancelWithoutHandlerIsSilent() : void{
        $form = BaseConfirmForm::create("T", "C", "Y", "N", static function() : void{ self::fail("must not confirm"); });
        $form->handleResponse($this->createPlayer(), false);
        $form->handleResponse($this->createPlayer(), null);
        $this->addToAssertionCount(1);
    }

    /** @return array<string, array{mixed}> */
    public static function invalidConfirmResponses() : array{
        return [
            "int" => [1],
            "string" => ["true"],
            "array" => [[true]],
            "float" => [1.0],
        ];
    }

    #[DataProvider('invalidConfirmResponses')]
    public function testConfirmFormTamperedResponseThrowsValidationException(mixed $data) : void{
        $fail = static function() : void{ self::fail("must not be called"); };
        $form = BaseConfirmForm::create("T", "C", "Y", "N", $fail, $fail);
        $this->expectException(FormValidationException::class);
        $form->handleResponse($this->createPlayer(), $data);
    }

    public function testSelectFormJsonAndNumericButtonText() : void{
        $noop = static function(Player $p, int $i) : void{};
        $form = new BaseSelectForm("Title", "Pick", ["First" => $noop, "42" => $noop]);
        self::assertSame([
            "type" => "form",
            "title" => "Title",
            "content" => "Pick",
            "buttons" => [["text" => "First"], ["text" => "42"]]
        ], $this->json($form));
        self::assertSame('"42"', json_encode($this->json($form)["buttons"][1]["text"]));
    }

    public function testSelectFormWithoutButtonsSendsEmptyList() : void{
        self::assertSame([], $this->json(new BaseSelectForm("T", "C", []))["buttons"]);
    }

    public function testSelectFormCallsTheHandlerOfTheButton() : void{
        $player = $this->createPlayer();
        $calls = [];
        $form = new BaseSelectForm("T", "C", [
            "A" => function(Player $p, int $i) use (&$calls, $player) : void{
                self::assertSame($player, $p);
                $calls[] = "A$i";
            },
            "B" => function(Player $p, int $i) use (&$calls) : void{ $calls[] = "B$i"; },
        ]);
        $player->sendForm($form);
        self::assertTrue($player->onFormSubmit($this->sent[0][0], 1));
        self::assertSame(["B1"], $calls);

        $form->handleResponse($player, 0);
        self::assertSame(["B1", "A0"], $calls);
    }

    public function testSelectFormCloseCallsOnClose() : void{
        $closed = 0;
        $form = new BaseSelectForm(
            "T",
            "C",
            ["A" => static function() : void{ self::fail("must not select"); }],
            function(Player $p) use (&$closed) : void{ ++$closed; }
        );
        $form->handleResponse($this->createPlayer(), null);
        self::assertSame(1, $closed);

        //Without a close handler closing is still silent
        (new BaseSelectForm("T", "C", []))->handleResponse($this->createPlayer(), null);
    }

    /** @return array<string, array{mixed}> */
    public static function invalidSelectResponses() : array{
        return [
            "negative" => [-1],
            "out of range" => [2],
            "huge" => [PHP_INT_MAX],
            "string" => ["0"],
            "float" => [1.0],
            "bool" => [true],
            "array" => [[0]],
        ];
    }

    #[DataProvider('invalidSelectResponses')]
    public function testSelectFormTamperedResponseThrowsValidationException(mixed $data) : void{
        $fail = static function() : void{ self::fail("must not select"); };
        $form = new BaseSelectForm("T", "C", ["A" => $fail, "B" => $fail]);
        $this->expectException(FormValidationException::class);
        $form->handleResponse($this->createPlayer(), $data);
    }

    public function testSelectFormRejectsNonClosureHandler() : void{
        $this->expectException(\InvalidArgumentException::class);
        new BaseSelectForm("T", "C", ["A" => "strlen"]); // @phpstan-ignore argument.type
    }
}
