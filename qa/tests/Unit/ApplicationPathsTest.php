<?php

use Hybrid\Core\Application;

it( 'withConfigPath() sets the config path and bootstrap() reads it', function () {
    $config = hybrid_core_temp_dir( 'config' );
    file_put_contents( $config . '/app.php', "<?php return [ 'name' => 'Paths' ];" );

    $app = Application::configure( $this->basePath )
        ->withConfigPath( $config )
        ->withStoragePath( $this->storagePath )
        ->create();
    $app->bootstrap();

    expect( $app->configPath() )->toBe( $config )
        ->and( $app['config']->get( 'app.name' ) )->toBe( 'Paths' );
} );

it( 'withStoragePath() puts the cache files under storage/cache', function () {
    $app   = Application::configure( $this->basePath )->withStoragePath( $this->storagePath )->create();
    $cache = $this->storagePath . DIRECTORY_SEPARATOR . 'cache/';

    expect( $app->storagePath() )->toBe( $this->storagePath )
        ->and( $app->getCachedServicesPath() )->toBe( $cache . 'services.php' )
        ->and( $app->getCachedPackagesPath() )->toBe( $cache . 'packages.php' )
        ->and( $app->getCachedConfigPath() )->toBe( $cache . 'config.php' )
        ->and( $app->getCachedEventsPath() )->toBe( $cache . 'events.php' );
} );

it( 'creates no bootstrap/cache folder under the base path', function () {
    $app = Application::configure( $this->basePath )->withStoragePath( $this->storagePath )->create();
    $app->bootstrap();

    expect( is_dir( $this->basePath . '/bootstrap/cache' ) )->toBeFalse()
        ->and( is_file( $this->storagePath . '/cache/services.php' ) )->toBeTrue();
} );

it( 'lets HYBRID_CORE_SERVICES_CACHE override the storage default', function () {
    // A relative override resolves against the base path. Absolute overrides
    // count only with a '/' or '\' prefix, so this test stays relative.
    $_ENV['HYBRID_CORE_SERVICES_CACHE'] = 'elsewhere/services.php';

    try {
        $app = Application::configure( $this->basePath )->withStoragePath( $this->storagePath )->create();

        expect( $app->getCachedServicesPath() )->toBe( $app->basePath( 'elsewhere/services.php' ) );
    } finally {
        unset( $_ENV['HYBRID_CORE_SERVICES_CACHE'] );
    }
} );
