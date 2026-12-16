<?php

namespace Hybrid\Core\Tests\Fixtures\Events;

class DemoEvent {

    public function __construct( public string $name = 'demo' ) {}

}
