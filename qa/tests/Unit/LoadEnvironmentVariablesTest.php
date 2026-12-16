<?php

use Hybrid\Core\Application;
use Hybrid\Core\Bootstrap\LoadEnvironmentVariables;

/**
 * The loader as it behaves when vlucas/phpdotenv is not installed.
 */
class QaLoadEnvWithoutDotenv extends LoadEnvironmentVariables {

    protected function dotenvAvailable(): bool {
        return false;
    }

}

afterEach( function () {
    unset( $_ENV['QA_DOTENV_X'], $_SERVER['QA_DOTENV_X'] );
    putenv( 'QA_DOTENV_X' );
} );

it( 'skips the .env file when phpdotenv is not installed', function () {
    file_put_contents( $this->basePath . '/.env', "QA_DOTENV_X=loaded\n" );
    $app = new Application( $this->basePath );

    ( new QaLoadEnvWithoutDotenv() )->bootstrap( $app );

    expect( \Hybrid\Tools\env( 'QA_DOTENV_X' ) )->toBeNull();
} );

it( 'loads the .env file when phpdotenv is installed', function () {
    file_put_contents( $this->basePath . '/.env', "QA_DOTENV_X=loaded\n" );
    $app = new Application( $this->basePath );

    ( new LoadEnvironmentVariables() )->bootstrap( $app );

    expect( \Hybrid\Tools\env( 'QA_DOTENV_X' ) )->toBe( 'loaded' );
} );
