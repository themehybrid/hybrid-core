<?php

use Hybrid\Core\AliasLoader;
use Hybrid\Core\Application;
use Hybrid\Core\Facades\Facade;

it( 'writes real-time facades under storage/cache', function () {
    $app = Application::configure( $this->basePath )->withStoragePath( $this->storagePath )->create();
    Facade::setFacadeApplication( $app );

    // A class name no other test declares, since PHP cannot declare a class twice.
    AliasLoader::getInstance()->load( 'Facades\Theme\Mailer' . bin2hex( random_bytes( 4 ) ) );

    expect( glob( $this->storagePath . '/cache/facade-*.php' ) )->toHaveCount( 1 );
} );

it( 'loads a real-time facade without a writable storage folder', function () {
    $app = Application::configure( $this->basePath )->withStoragePath( unwritable_storage_path() )->create();
    Facade::setFacadeApplication( $app );

    $alias = 'Facades\Theme\Mailer' . bin2hex( random_bytes( 4 ) );
    AliasLoader::getInstance()->load( $alias );

    expect( class_exists( $alias, false ) )->toBeTrue();
} );

it( 'never runs a file planted where a temp-folder facade would go', function () {
    $app = Application::configure( $this->basePath )->withStoragePath( unwritable_storage_path() )->create();
    Facade::setFacadeApplication( $app );

    $alias   = 'Facades\Theme\Mailer' . bin2hex( random_bytes( 4 ) );
    $planted = sys_get_temp_dir() . '/hybrid-core-' . md5( $app->basePath() ) . '/facade-' . sha1( $alias ) . '.php';
    is_dir( dirname( $planted ) ) || mkdir( dirname( $planted ), 0777, true );
    file_put_contents( $planted, '<?php $GLOBALS["qa_planted_ran"] = true;' );

    AliasLoader::getInstance()->load( $alias );

    expect( $GLOBALS['qa_planted_ran'] ?? false )->toBeFalse()
        ->and( class_exists( $alias, false ) )->toBeTrue();
} );
