<?php

use Hybrid\Container\Container;
use Hybrid\Contracts\Core\ExceptionRenderer;
use Hybrid\Core\Exceptions\Handler;
use Hybrid\Core\Exceptions\WordPressRenderer;
use Hybrid\Tools\Config\Repository;

/**
 * Thrown by the test wp_die() handler, so the test can read what wp_die() got.
 */
class QaWpDie extends RuntimeException {

    public function __construct( public $body, public $title, public array $args ) {
        parent::__construct( 'wp_die' );
    }

}

function qa_render_through_handler( ?string $renderer, ?bool $showDetails = null ): QaWpDie|Throwable {
    $container = new Container();
    $container->instance( 'config', new Repository( [ 'app' => [ 'exception_renderer' => $renderer ] ] ) );

    if ( null !== $showDetails ) {
        $container->instance( ExceptionRenderer::class, new WordPressRenderer( $showDetails ) );
    }

    $die = static fn() => static function ( $body, $title, $args ) {
        throw new QaWpDie( $body, $title, (array) $args );
    }; // phpcs:ignore Generic.CodeAnalysis.EmptyPHPStatement.SemicolonWithoutCodeDetected -- ends the statement; the sniff misreads the nested closure.
    add_filter( 'wp_die_handler', $die );

    try {
        ( new Handler( $container ) )->render( null, new RuntimeException( 'Disk <script>alert(1)</script> full' ) );
    } catch ( Throwable $e ) {
        return $e;
    } finally {
        remove_filter( 'wp_die_handler', $die );
    }

    throw new LogicException( 'render() returned' );
}

it( 'rethrows when the WordPress renderer is not turned on', function () {
    $result = qa_render_through_handler( null );

    expect( $result )->toBeInstanceOf( RuntimeException::class )
        ->and( $result )->not->toBeInstanceOf( QaWpDie::class )
        ->and( $result->getMessage() )->toBe( 'Disk <script>alert(1)</script> full' );
} );

it( 'shows a generic page with status 500 and hides the exception by default', function () {
    // The qa WordPress has WP_DEBUG on and WP_DEBUG_DISPLAY off.
    $result = qa_render_through_handler( 'wordpress' ); // phpcs:ignore WordPress.WP.CapitalPDangit

    expect( $result )->toBeInstanceOf( QaWpDie::class )
        ->and( $result->args['response'] )->toBe( 500 )
        ->and( $result->body )->not->toContain( 'Disk' )
        ->and( $result->body )->not->toContain( 'RuntimeException' );
} );

it( 'shows the class, message and trace, escaped, when debug display is on', function () {
    $result = qa_render_through_handler( 'wordpress', true ); // phpcs:ignore WordPress.WP.CapitalPDangit

    expect( $result )->toBeInstanceOf( QaWpDie::class )
        ->and( $result->args['response'] )->toBe( 500 )
        ->and( $result->body )->toContain( 'RuntimeException' )
        ->and( $result->body )->toContain( 'Disk &lt;script&gt;alert(1)&lt;/script&gt; full' )
        ->and( $result->body )->not->toContain( '<script>' )
        ->and( $result->body )->toContain( 'WordPressRendererTest.php' );
} );

it( 'hides the exception when debug display is off', function () {
    $html = ( new WordPressRenderer( false ) )->render( new RuntimeException( 'secret path /var/www' ) );

    expect( $html )->not->toContain( 'secret path' )
        ->and( $html )->not->toBe( '' );
} );
