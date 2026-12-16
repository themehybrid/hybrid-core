<?php

use Hybrid\Core\Application;

it( 'throws without a base path', fn() => new Application() )
    ->throws( InvalidArgumentException::class, 'Hybrid Core needs a base path' );

it( 'throws with an empty base path', fn() => new Application( '' ) )
    ->throws( InvalidArgumentException::class, 'Hybrid Core needs a base path' );

it( 'does not bootstrap on construction', function () {
    $app = new Application( $this->basePath );

    expect( $app->hasBeenBootstrapped() )->toBeFalse()
        ->and( $app->isBooted() )->toBeFalse();
} );

it( 'create() returns an app that is not bootstrapped', function () {
    $app = Application::configure( $this->basePath )->create();

    expect( $app->hasBeenBootstrapped() )->toBeFalse();
} );

it( 'bootstrap() loads config and boots providers', function () {
    $app = Application::configure( $this->basePath )->withStoragePath( $this->storagePath )->create();
    $app->bootstrap();

    expect( $app->isBooted() )->toBeTrue()
        ->and( $app->bound( 'config' ) )->toBeTrue()
        ->and( \Hybrid\Core\AliasLoader::getInstance()->getAliases()['Str'] ?? null )->toBe( \Hybrid\Tools\Str::class );
} );

it( 'boot() before bootstrap() explains what to do', fn() => ( new Application( $this->basePath ) )->boot() )
    ->throws( RuntimeException::class, 'Call bootstrap() before boot()' );

it( 'second app on the same copy keeps booted() and app() pointing at the first', function () {
    $first = Application::configure( $this->basePath )->withStoragePath( $this->storagePath )->create();
    $first->bootstrap();

    $second = \Hybrid\booted() ? \Hybrid\app() : new Application( $this->basePath );

    expect( $second )->toBe( $first );
} );
