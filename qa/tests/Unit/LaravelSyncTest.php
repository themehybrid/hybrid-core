<?php

use Hybrid\Container\Container;
use Hybrid\Core\Application;

interface QaSyncService {}

class QaSyncDefault implements QaSyncService {}

class QaSyncChosen implements QaSyncService {}

class QaSyncNeeded {}

enum QaSyncEnv: string {
    case Local = 'local';
}

it( 'reports Hybrid Core 8.0.0-alpha.1', function () {
    expect( Application::VERSION )->toBe( '8.0.0-alpha.1' );
} );

it( 'passes a nullable default instead of building an unbound class', function () {
    $container = new Container();

    $result = $container->call( static fn( ?QaSyncNeeded $needed = null ) => $needed );

    expect( $result )->toBeNull();
} );

it( 'still injects a bound class into a nullable parameter', function () {
    $container = new Container();
    $container->bind( QaSyncNeeded::class, static fn() => new QaSyncNeeded() );

    $result = $container->call( static fn( ?QaSyncNeeded $needed = null ) => $needed );

    expect( $result )->toBeInstanceOf( QaSyncNeeded::class );
} );

it( 'binds through a BindWhen attribute whose condition holds', function () {
    require_once dirname( __DIR__ ) . '/Fixtures/bind-when.php';

    $container = new Container();

    expect( $container->make( 'QaSyncConditional' ) )->toBeInstanceOf( QaSyncChosen::class );
} )->skip( PHP_VERSION_ID < 80500, 'closures in attribute arguments need PHP 8.5' );

it( 'throws on a circular alias instead of recursing forever', function () {
    $container = new Container();
    $container->alias( 'qa.a', 'qa.b' );
    $container->alias( 'qa.b', 'qa.a' );

    expect( fn() => $container->getAlias( 'qa.a' ) )->toThrow( LogicException::class, 'Circular alias reference' );
} );

it( 'matches the environment against an enum', function () {
    $app = new Application( $this->basePath );
    $app['env'] = 'local';

    expect( $app->environment( QaSyncEnv::Local ) )->toBeTrue();
} );
