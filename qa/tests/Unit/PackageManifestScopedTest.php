<?php

namespace Qa_Scoped\Hybrid\Core {

    /**
     * What php-scoper makes of PackageManifest in a copy prefixed `Qa_Scoped`.
     */
    class PackageManifest extends \Hybrid\Core\PackageManifest {

    }

}

namespace Qa_Scoped\Acme {

    class DemoServiceProvider {

    }

    class DemoFacade {

    }

}

namespace Qa_Unscoped {

    /**
     * A class from a namespace the scoper was told to leave alone.
     */
    class KeptProvider {

    }

}

namespace {

    use Hybrid\Filesystem\Filesystem;

    function qa_scoped_manifest( string $class ): object {
        $base = sys_get_temp_dir() . '/hybrid-qa-manifest-' . bin2hex( random_bytes( 4 ) );
        mkdir( $base . '/vendor/composer', 0777, true );
        mkdir( $base . '/cache', 0777, true );

        // php-scoper prefixes PHP code, not the class names in installed.json.
        file_put_contents( $base . '/vendor/composer/installed.json', json_encode( [
            'packages' => [
                [
                    'name'  => 'acme/demo',
                    'extra' => [
                        'hybrid-core' => [
                            'providers' => [ 'Acme\\DemoServiceProvider', 'Qa_Unscoped\\KeptProvider' ],
                            'aliases'   => [ 'Demo' => 'Acme\\DemoFacade' ],
                        ],
                    ],
                ],
            ],
        ] ) );

        return new $class( new Filesystem(), $base, $base . '/cache/packages.php' );
    }

    it( 'adds the scoped prefix to discovered class names in a scoped copy', function () {
        $manifest = qa_scoped_manifest( \Qa_Scoped\Hybrid\Core\PackageManifest::class );

        expect( $manifest->providers() )->toBe( [ 'Qa_Scoped\\Acme\\DemoServiceProvider', 'Qa_Unscoped\\KeptProvider' ] )
            ->and( $manifest->aliases() )->toBe( [ 'Demo' => 'Qa_Scoped\\Acme\\DemoFacade' ] );
    } );

    it( 'leaves discovered class names alone in an unscoped copy', function () {
        $manifest = qa_scoped_manifest( \Hybrid\Core\PackageManifest::class );

        expect( $manifest->providers() )->toBe( [ 'Acme\\DemoServiceProvider', 'Qa_Unscoped\\KeptProvider' ] )
            ->and( $manifest->aliases() )->toBe( [ 'Demo' => 'Acme\\DemoFacade' ] );
    } );

}
