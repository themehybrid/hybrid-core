<?php

use Hybrid\Core\Application;
use Hybrid\Core\Bootstrap\GenerateStorageStructures;

function qa_stylesheet_app( string $base, string $storage, string $stylesheet ): Application {
    $GLOBALS['qa_stylesheet'] = static fn() => $stylesheet;
    add_filter( 'stylesheet', $GLOBALS['qa_stylesheet'] );

    $app = new Application( $base );
    $app->useStoragePath( $storage );
    ( new GenerateStorageStructures() )->bootstrap( $app );

    remove_filter( 'stylesheet', $GLOBALS['qa_stylesheet'] );

    return $app;
}

function qa_seed_cache( string $storage ): void {
    is_dir( $storage . '/cache' ) || mkdir( $storage . '/cache', 0777, true );

    foreach ( [ 'services', 'packages', 'config', 'events', 'facade-abc' ] as $name ) {
        file_put_contents( $storage . '/cache/' . $name . '.php', '<?php return [];' );
    }
}

it( 'deletes cached manifests when the active theme changed', function () {
    qa_seed_cache( $this->storagePath );
    file_put_contents( $this->storagePath . '/cache/.stylesheet', 'other' );

    qa_stylesheet_app( $this->basePath, $this->storagePath, 'child-theme' );

    expect( glob( $this->storagePath . '/cache/*.php' ) )->toBe( [] )
        ->and( file_get_contents( $this->storagePath . '/cache/.stylesheet' ) )->toBe( 'child-theme' );
} );

it( 'keeps cached manifests when the active theme is the same', function () {
    qa_seed_cache( $this->storagePath );
    file_put_contents( $this->storagePath . '/cache/.stylesheet', 'child-theme' );

    qa_stylesheet_app( $this->basePath, $this->storagePath, 'child-theme' );

    expect( glob( $this->storagePath . '/cache/*.php' ) )->toHaveCount( 5 );
} );

it( 'does nothing when storage is not writable', function () {
    ob_start();
    qa_stylesheet_app( $this->basePath, unwritable_storage_path(), 'child-theme' );

    expect( ob_get_clean() )->toBe( '' );
} );

it( 'never loads a cached config left by another theme', function () {
    qa_seed_cache( $this->storagePath );
    file_put_contents( $this->storagePath . '/cache/config.php', "<?php return [ 'app' => [ 'qa_stale' => true ] ];" );
    file_put_contents( $this->storagePath . '/cache/.stylesheet', 'other' );

    $stylesheet = static fn() => 'child-theme';
    add_filter( 'stylesheet', $stylesheet );

    $app = Application::configure( $this->basePath )->withStoragePath( $this->storagePath )->create();
    ob_start();
    $app->bootstrap();
    ob_end_clean();

    remove_filter( 'stylesheet', $stylesheet );

    expect( $app['config']->get( 'app.qa_stale' ) )->toBeNull();
} );
