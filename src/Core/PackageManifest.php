<?php

namespace Hybrid\Core;

use Hybrid\Filesystem\Filesystem;
use Hybrid\Tools\Collection;
use Hybrid\Tools\Env;

class PackageManifest {
    /**
     * The filesystem instance.
     *
     * @var \Hybrid\Filesystem\Filesystem
     */
    public $files;

    /**
     * The base path.
     *
     * @var string
     */
    public $basePath;

    /**
     * The vendor path.
     *
     * @var string
     */
    public $vendorPath;

    /**
     * The manifest path.
     *
     * @var string|null
     */
    public $manifestPath;

    /**
     * The loaded manifest array.
     *
     * @var array|null
     */
    public $manifest;

    /**
     * Create a new package manifest instance.
     *
     * @param \Hybrid\Filesystem\Filesystem $files
     * @param string                        $basePath
     * @param string                        $manifestPath
     */
    public function __construct( Filesystem $files, $basePath, $manifestPath ) {
        $this->files        = $files;
        $this->basePath     = $basePath;
        $this->manifestPath = $manifestPath;
        $this->vendorPath   = Env::get( 'COMPOSER_VENDOR_DIR' ) ?: $basePath . '/vendor';
    }

    /**
     * Get all of the service provider class names for all packages.
     *
     * @return array
     */
    public function providers() {
        return $this->config( 'providers' );
    }

    /**
     * Get all of the aliases for all packages.
     *
     * @return array
     */
    public function aliases() {
        return $this->config( 'aliases' );
    }

    /**
     * Get all of the values for all packages for the given configuration name.
     *
     * @param string $key
     *
     * @return array
     */
    public function config( $key ) {
        return ( new Collection( $this->getManifest() ) )
            ->flatMap( fn( $configuration ) => (array) ( $configuration[ $key ] ?? [] ) )
            ->filter()
            ->map( fn( $class ) => $this->scoped( $class ) )
            ->all();
    }

    /**
     * Add this copy's scoped prefix to a discovered class name.
     *
     * php-scoper prefixes PHP code but not the class names packages list in
     * installed.json. A name stays as written when no prefixed class exists, as
     * for a namespace the scoper was told to leave alone.
     *
     * @param mixed $class
     *
     * @return mixed
     */
    protected function scoped( $class ) {
        // Count segments: php-scoper rewrites a class-like suffix literal, so substr() on one breaks.
        $prefix = implode( '\\', array_slice( explode( '\\', static::class ), 0, -3 ) );
        $prefix = '' === $prefix ? '' : $prefix . '\\';

        if ( '' === $prefix || ! is_string( $class ) || str_starts_with( $class, $prefix ) ) {
            return $class;
        }

        return class_exists( $prefix . $class ) ? $prefix . $class : $class;
    }

    /**
     * Get the current package manifest.
     *
     * @return array
     */
    protected function getManifest() {
        if ( ! is_null( $this->manifest ) ) {
            return $this->manifest;
        }

        if ( ! is_file( $this->manifestPath ) ) {
            $this->build();

            if ( ! is_null( $this->manifest ) ) {
                return $this->manifest;
            }
        }

        return $this->manifest = is_file( $this->manifestPath )
            ? $this->files->getRequire( $this->manifestPath )
            : [];
    }

    /**
     * Build the manifest and write it to disk.
     *
     * @return void
     */
    public function build() {
        $packages = [];

        if ( $this->files->exists( $path = $this->vendorPath . '/composer/installed.json' ) ) {
            $installed = json_decode( $this->files->get( $path ), true );

            $packages = $installed['packages'] ?? $installed;
        }

        $ignoreAll = in_array( '*', $ignore = $this->packagesToIgnore() );

        $this->write( ( new Collection( $packages ) )->mapWithKeys( function ( $package ) {
            return [ $this->format( $package['name'] ) => $package['extra']['hybrid-core'] ?? [] ];
        } )->each( function ( $configuration ) use ( &$ignore ) {
            $ignore = array_merge( $ignore, $configuration['dont-discover'] ?? [] );
        } )->reject( function ( $configuration, $package ) use ( $ignore, $ignoreAll ) {
            return $ignoreAll || in_array( $package, $ignore ) || empty( $configuration );
        } )->all() );
    }

    /**
     * Format the given package name.
     *
     * @param string $package
     *
     * @return string
     */
    protected function format( $package ) {
        return str_replace( $this->vendorPath . '/', '', $package );
    }

    /**
     * Get all of the package names that should be ignored.
     *
     * @return array
     */
    protected function packagesToIgnore() {
        if ( ! is_file( $this->basePath . '/composer.json' ) ) {
            return [];
        }

        return json_decode( file_get_contents(
            $this->basePath . '/composer.json'
        ), true )['extra']['hybrid-core']['dont-discover'] ?? [];
    }

    /**
     * Write the given manifest array to disk.
     *
     * @param array $manifest
     *
     * @return void
     */
    protected function write( array $manifest ) {
        // No writable folder: keep the manifest for this request only.
        if ( ! is_writable( dirname( $this->manifestPath ) ) ) {
            $this->manifest = $manifest;

            return;
        }

        $this->files->replace(
            $this->manifestPath, '<?php return ' . var_export( $manifest, true ) . ';'
        );
    }
}
