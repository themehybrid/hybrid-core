<?php

namespace Hybrid\Core\Exceptions;

use Hybrid\Contracts\Core\ExceptionRenderer;

/**
 * Renders an exception as the HTML body of a WordPress error page.
 *
 * Visitors see a generic message. The class, message and trace appear only
 * when WordPress shows debug output (WP_DEBUG and WP_DEBUG_DISPLAY).
 */
class WordPressRenderer implements ExceptionRenderer {

    /**
     * Whether to show the exception details.
     */
    protected bool $showDetails;

    /**
     * Create the renderer.
     *
     * @param bool|null $showDetails Defaults to WP_DEBUG && WP_DEBUG_DISPLAY.
     */
    public function __construct( ?bool $showDetails = null ) {
        $this->showDetails = $showDetails ?? (
            defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY
        );
    }

    /**
     * Renders the given exception as HTML.
     *
     * @param \Throwable $throwable
     *
     * @return string
     */
    public function render( $throwable ) {
        $html = '<p>' . esc_html__( 'Something went wrong. Please try again later.' ) . '</p>';

        if ( ! $this->showDetails ) {
            return $html;
        }

        return $html
            . '<p><strong>' . esc_html( get_class( $throwable ) ) . '</strong>: ' . esc_html( $throwable->getMessage() ) . '</p>'
            . '<p>' . esc_html( $throwable->getFile() . ':' . $throwable->getLine() ) . '</p>'
            . '<pre>' . esc_html( $throwable->getTraceAsString() ) . '</pre>';
    }

}
