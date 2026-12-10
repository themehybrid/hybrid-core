<?php

// A closure in an attribute argument is PHP 8.5 syntax: require this file only on 8.5+.

#[\Hybrid\Container\Attributes\BindWhen( \QaSyncChosen::class, static fn() => true )]
interface QaSyncConditional {}
