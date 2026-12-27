<?php

namespace Wcms\Tests;

use LogicException;
use Wcms\Controllerhome;
use Wcms\Modelpage;
use Wcms\Pagev2;
use Wcms\User;
use PHPUnit\Framework\TestCase;

class ControllerhomeTest extends TestCase
{
    /**
     * @return array<string, array{bool, bool, string}>
     */
    public function uploads(): array
    {
        return [
            'replace existing page' => [true, true, Controllerhome::FLASH_SUCCESS],
            'keep existing page' => [true, false, Controllerhome::FLASH_WARNING],
            'add new page even with replace checked' => [false, true, Controllerhome::FLASH_SUCCESS],
        ];
    }

    /**
     * @dataProvider uploads
     */
    public function testUpload(bool $exists, bool $erase, string $flash): void
    {
        $page = new Pagev2(['id' => 'demo', 'title' => 'After']);
        $manager = $this->createMock(Modelpage::class);
        $manager->method('getfromfile')->willReturn($page);
        $manager->method('exist')->willReturn($exists);
        $manager->expects($exists ? $this->never() : $this->once())->method('add')->with($page);
        $manager->expects($exists && $erase ? $this->once() : $this->never())->method('update')->with($page);
        $manager->expects($exists && $erase ? $this->once() : $this->never())->method('removecache')->with('demo');

        $controller = new class ($manager) extends Controllerhome {
            public function __construct(Modelpage $manager)
            {
                $this->pagemanager = $manager;
                $this->user = new User(['id' => 'editor', 'level' => User::SUPEREDITOR]);
            }

            protected function sendflashmessage(string $content, string $type = self::FLASH_INFO): void
            {
                // Stop before the controller writes to the session and redirects.
                throw new LogicException($type);
            }
        };

        $post = $_POST;
        $_POST = ['erase' => $erase, 'datecreation' => false, 'author' => false];
        try {
            $controller->upload();
        } catch (LogicException $e) {
            $this->assertSame($flash, $e->getMessage());
        } finally {
            $_POST = $post;
        }
    }
}
