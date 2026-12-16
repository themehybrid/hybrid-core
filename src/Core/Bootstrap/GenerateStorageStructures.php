<?php

namespace Hybrid\Core\Bootstrap;

use Hybrid\Contracts\Core\Application;
use Hybrid\Filesystem\Filesystem;

class GenerateStorageStructures {
    /**
     * Create the cache folders that are missing, only under the writable storage folder.
     *
     * @return void
     */
    public function bootstrap( Application $app ) {
        $root = $app->writableStoragePath();

        // Nothing writable: cache manifests stay in memory for this request.
        if ( null === $root ) {
            return;
        }

        $files = new Filesystem;

        $directories = [
            $app->getCachedServicesPath(),
            $app->getCachedPackagesPath(),
            $app->getCachedConfigPath(),
            $app->getCachedEventsPath(),
        ];

        foreach ( array_unique( array_map( 'dirname', $directories ) ) as $directory ) {
            if ( ! str_starts_with( $directory, $root ) || $files->isDirectory( $directory ) ) {
                continue;
            }

            $files->ensureDirectoryExists( $directory );
        }

        $this->forgetManifestsOfAnotherTheme( $app );
    }

    /**
     * Delete cached manifests written while another theme was active.
     *
     * Child themes of one parent share its storage, and a switch can happen
     * while the parent is inactive, so a marker is checked instead of a hook.
     *
     * @return void
     */
    protected function forgetManifestsOfAnotherTheme( Application $app ) {
        if ( ! function_exists( 'get_stylesheet' ) ) {
            return;
        }

        $marker     = $app->storagePath( 'cache/.stylesheet' );
        $stylesheet = get_stylesheet();

        if ( is_file( $marker ) && file_get_contents( $marker ) === $stylesheet ) {
            return;
        }

        foreach ( glob( $app->storagePath( 'cache/*.php' ) ) ?: [] as $file ) {
            @unlink( $file );
        }

        if ( is_dir( dirname( $marker ) ) ) {
            @file_put_contents( $marker, $stylesheet );
        }
    }
}
