<?php

namespace Hybrid\Core\Tests\Fixtures\Listeners;

use Hybrid\Core\Tests\Fixtures\Events\DemoEvent;

class DemoListener {

    public static array $handled = [];

    public function handle( DemoEvent $event ): void {
        static::$handled[] = $event->name;
    }

}
