<?php

/**
 * Each test gets its own base path and storage path under the system temp
 * folder, so no test sees another's config, cache or manifest files.
 */
if ( ! function_exists( 'hybrid_core_temp_dir' ) ) {
    function hybrid_core_temp_dir( string $name ): string {
        $dir = sys_get_temp_dir() . '/hybrid-core-qa/' . $name . '-' . bin2hex( random_bytes( 4 ) );

        mkdir( $dir, 0777, true );

        return $dir;
    }
}

// NOT a static closure: Pest binds these closures to the TestCase instance.
uses()->beforeEach( function () {
    $this->basePath    = hybrid_core_temp_dir( 'base' );
    $this->storagePath = hybrid_core_temp_dir( 'storage' );
} )->in( 'Unit' );
