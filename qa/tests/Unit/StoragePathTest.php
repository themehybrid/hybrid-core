<?php

use Hybrid\Core\Application;
use Hybrid\Core\Bootstrap\GenerateStorageStructures;

it( 'defaults storage to wp-content/cache/hybrid-core/<slug>', function () {
    $app = new Application( $this->basePath );

    expect( $app->storagePath() )->toBe( $app->joinPaths( WP_CONTENT_DIR, 'cache/hybrid-core/' . basename( $this->basePath ) ) );
} );

it( 'keeps theme storage under cache/hybrid-core/themes/<slug>', function () {
    $app = new Application( get_theme_root() . '/my-theme' );

    expect( $app->storagePath() )->toBe( $app->joinPaths( WP_CONTENT_DIR, 'cache/hybrid-core/themes/my-theme' ) );
} );

it( 'keeps plugin storage under cache/hybrid-core/plugins/<slug>', function () {
    $app = new Application( WP_PLUGIN_DIR . '/my-plugin' );

    expect( $app->storagePath() )->toBe( $app->joinPaths( WP_CONTENT_DIR, 'cache/hybrid-core/plugins/my-plugin' ) );
} );

it( 'lets useStoragePath win over the default', function () {
    $app = new Application( $this->basePath );
    $app->useStoragePath( $this->storagePath );

    expect( $app->storagePath() )->toBe( $this->storagePath );
} );

it( 'lets HYBRID_CORE_STORAGE_PATH win over the default', function () {
    $_ENV['HYBRID_CORE_STORAGE_PATH'] = $this->storagePath;

    try {
        expect( ( new Application( $this->basePath ) )->storagePath() )->toBe( $this->storagePath );
    } finally {
        unset( $_ENV['HYBRID_CORE_STORAGE_PATH'] );
    }
} );

it( 'returns null and falls back nowhere when storage cannot be written', function () {
    $app = Application::configure( $this->basePath )->withStoragePath( unwritable_storage_path() )->create();

    expect( $app->writableStoragePath() )->toBeNull()
        ->and( is_dir( $app->joinPaths( WP_CONTENT_DIR, 'cache/hybrid-core/' . basename( $app->storagePath() ) ) ) )->toBeFalse();
} );

it( 'creates the storage folder on boot when missing', function () {
    $storage = $this->storagePath . '/missing/my-theme';
    $app     = Application::configure( $this->basePath )->withStoragePath( $storage )->create();
    $app->bootstrap();

    expect( is_file( $storage . '/cache/services.php' ) )->toBeTrue();
} );

it( 'keeps manifests in memory when nothing is writable', function () {
    $app = Application::configure( $this->basePath )->withStoragePath( unwritable_storage_path() )->create();

    ob_start();
    $app->bootstrap();
    $output = ob_get_clean();

    expect( $app->isBooted() )->toBeTrue()
        ->and( $app->getLoadedProviders() )->not->toBeEmpty()
        ->and( file_exists( $app->getCachedServicesPath() ) )->toBeFalse()
        ->and( $output )->toBe( '' );
} );

it( 'keeps one storage folder when a second project shares the app', function () {
    $app    = Application::configure( $this->basePath )->withStoragePath( $this->storagePath )->create();
    $before = $app->storagePath();
    $app->usePublicPath( $this->basePath . '/plugin/public' );

    expect( $app->storagePath() )->toBe( $before );
} );

it( 'resolves a relative HYBRID_CORE_EVENTS_CACHE against the base path', function () {
    $_ENV['HYBRID_CORE_EVENTS_CACHE'] = 'custom/events.php';

    try {
        $app = Application::configure( $this->basePath )->withStoragePath( $this->storagePath )->create();

        expect( $app->getCachedEventsPath() )->toBe( $app->basePath( 'custom/events.php' ) );
    } finally {
        unset( $_ENV['HYBRID_CORE_EVENTS_CACHE'] );
    }
} );

it( 'creates no folder when the storage folders already exist', function () {
    $first = Application::configure( $this->basePath )->withStoragePath( $this->storagePath )->create();
    $first->bootstrap();

    $cache = dirname( $first->getCachedServicesPath() );
    touch( $cache, 1_000_000_000 );
    touch( $this->storagePath, 1_000_000_000 );
    clearstatcache();

    $second = new Application( $this->basePath );
    $second->useStoragePath( $this->storagePath );
    ( new GenerateStorageStructures() )->bootstrap( $second );
    clearstatcache();

    expect( filemtime( $cache ) )->toBe( 1_000_000_000 )
        ->and( filemtime( $this->storagePath ) )->toBe( 1_000_000_000 );
} );
