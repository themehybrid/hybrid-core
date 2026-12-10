<?php

use Hybrid\Core\AliasLoader;
use Hybrid\Core\Application;
use Hybrid\Core\EnvironmentDetector;
use Hybrid\Core\Facades\Facade;
use Hybrid\Core\ServiceProvider;

// Each test reaches a helper call that failed with "Call to undefined function Hybrid\Core\...".

it( 'reads the environment from an --env= console argument', function () {
    $env = ( new EnvironmentDetector() )->detect( fn() => 'production', [ 'wp', '--env=staging' ] );

    expect( $env )->toBe( 'staging' );
} );

it( 'fills the class name into a real-time facade stub', function () {
    $format = new ReflectionMethod( AliasLoader::class, 'formatFacadeStub' );

    $stub = $format->invoke( AliasLoader::getInstance(), 'Facades\\Theme\\Mailer', 'namespace DummyNamespace; class DummyClass {}' );

    expect( $stub )->toBe( 'namespace Facades\\Theme; class Mailer {}' );
} );

it( 'looks up the bootstrap providers file when no path is given', function () {
    Application::configure( $this->basePath )->withStoragePath( $this->storagePath )->create();

    expect( ServiceProvider::addProviderToBootstrapFile( 'Theme\ThemeServiceProvider' ) )->toBeFalse();
} );

it( 'finds a cached real-time facade class under storage', function () {
    Application::configure( $this->basePath )->withStoragePath( $this->storagePath )->create();
    $cached = $this->storagePath . '/framework/cache/facade-' . sha1( 'Facades\Theme\Mailer' ) . '.php';
    mkdir( dirname( $cached ), 0777, true );
    file_put_contents( $cached, '<?php' );

    $ensure = new ReflectionMethod( AliasLoader::class, 'ensureFacadeExists' );

    expect( realpath( $ensure->invoke( AliasLoader::getInstance(), 'Facades\Theme\Mailer' ) ) )->toBe( realpath( $cached ) );
} );

it( 'creates and loads a real-time facade', function () {
    $app = Application::configure( $this->basePath )->withStoragePath( $this->storagePath )->create();
    mkdir( $this->storagePath . '/framework/cache', 0777, true );
    Facade::setFacadeApplication( $app );

    AliasLoader::getInstance()->load( 'Facades\Hybrid\Filesystem\Filesystem' );

    expect( \Facades\Hybrid\Filesystem\Filesystem::exists( __FILE__ ) )->toBeTrue();
} );
