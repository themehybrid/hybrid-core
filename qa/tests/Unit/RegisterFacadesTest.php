<?php

use Hybrid\Core\AliasLoader;
use Hybrid\Core\Application;

/**
 * Bootstrap an app whose config folder holds the given app.php.
 */
function app_with_app_config( string $basePath, string $storagePath, string $appConfig ): Application {
    $config = hybrid_core_temp_dir( 'config' );
    file_put_contents( $config . '/app.php', $appConfig );

    $app = Application::configure( $basePath )
        ->withConfigPath( $config )
        ->withStoragePath( $storagePath )
        ->create();
    $app->bootstrap();

    return $app;
}

beforeEach( function () {
    // AliasLoader is a process-wide singleton; start each case empty.
    AliasLoader::setInstance( null );
} );

it( 'turns the default aliases off with an empty aliases list', function () {
    app_with_app_config( $this->basePath, $this->storagePath, "<?php return [ 'aliases' => [] ];" );

    expect( AliasLoader::getInstance()->getAliases() )->not->toHaveKey( 'Config' );
} );

it( 'registers the default aliases when app.aliases is missing', function () {
    app_with_app_config( $this->basePath, $this->storagePath, "<?php return [ 'name' => 'NoAliases' ];" );

    expect( AliasLoader::getInstance()->getAliases() )->toHaveKey( 'Config' );
} );

it( 'registers only the listed aliases when app.aliases has entries', function () {
    app_with_app_config(
        $this->basePath,
        $this->storagePath,
        "<?php return [ 'aliases' => [ 'Text' => Hybrid\\Tools\\Str::class ] ];"
    );

    expect( AliasLoader::getInstance()->getAliases() )->toHaveKey( 'Text' )
        ->not->toHaveKey( 'Config' );
} );
