<?php
/**
 * Build-time script that generates the bundled .po and .mo catalogs from the
 * maintained PHP translation arrays. It does not perform source extraction.
 *
 * Run from the plugin root:
 *   php bin/generate-languages.php
 *
 * No WordPress bootstrap required.
 */

// Block browser access; allow CLI execution.
// phpcs:ignore WordPress.Security.ValidatedSanitizedInput
if ( PHP_SAPI !== 'cli' && ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', true ); // satisfy the security guard in included files
}

// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$plugin_path = dirname( __DIR__ ) . '/'; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
define( 'REDSHAPE_EASYLABELS_PLUGIN_PATH', $plugin_path );

// ------------------------------------------------------------------
// Stub WP helpers used by the generator
// ------------------------------------------------------------------

if ( ! function_exists( 'wp_mkdir_p' ) ) {
    // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound
    function wp_mkdir_p( $dir ) {
        if ( ! file_exists( $dir ) ) {
            mkdir( $dir, 0755, true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir
        }
        return is_dir( $dir );
    }
}

// ------------------------------------------------------------------
// Load translation source classes
// ------------------------------------------------------------------

require_once $plugin_path . 'includes/class-redshape-easylabels-i18n.php';
require_once $plugin_path . 'includes/class-redshape-easylabels-language-generator.php';

// ------------------------------------------------------------------
// Generate all language files
// ------------------------------------------------------------------

echo "Generating bundled language catalogs...\n";

$redshape_easylabels_all_valid = true;
$redshape_easylabels_source    = Redshape_Easylabels_I18n::get_catalog_translations( 'en_US' );

foreach ( Redshape_Easylabels_Language_Generator::LOCALES as $redshape_easylabels_locale ) {
    $redshape_easylabels_translations = Redshape_Easylabels_I18n::get_catalog_translations( $redshape_easylabels_locale );
    $redshape_easylabels_plurals      = Redshape_Easylabels_I18n::get_plural_translations( $redshape_easylabels_locale );
    $redshape_easylabels_missing      = array_diff_key( $redshape_easylabels_source, $redshape_easylabels_translations );
    $redshape_easylabels_extra        = array_diff_key( $redshape_easylabels_translations, $redshape_easylabels_source );
    $redshape_easylabels_empty        = array_filter(
        $redshape_easylabels_translations,
        static function ( $redshape_easylabels_translation ) {
            return '' === $redshape_easylabels_translation;
        }
    );
    $redshape_easylabels_complete     = empty( $redshape_easylabels_missing ) && empty( $redshape_easylabels_extra ) && empty( $redshape_easylabels_empty );
    $redshape_easylabels_result       = $redshape_easylabels_complete
        && call_user_func(
            array( 'Redshape_Easylabels_Language_Generator', 'generate' ),
            $redshape_easylabels_locale,
            $redshape_easylabels_translations,
            $redshape_easylabels_plurals
        );
    $redshape_easylabels_valid     = $redshape_easylabels_result && Redshape_Easylabels_Language_Generator::validate_generated_files( $redshape_easylabels_locale );
    $redshape_easylabels_all_valid = $redshape_easylabels_all_valid && $redshape_easylabels_valid;
    echo ( $redshape_easylabels_valid ? '  ✓' : '  ✗' ) . "  {$redshape_easylabels_locale} (" . count( $redshape_easylabels_translations ) . ' singular keys, ' . count( $redshape_easylabels_plurals ) . ' plural entries, ' . count( $redshape_easylabels_missing ) . ' missing, ' . count( $redshape_easylabels_extra ) . " extra)\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

if ( ! $redshape_easylabels_all_valid ) {
    fwrite( STDERR, "\nGeneration or structural validation failed.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
    exit( 1 );
}

echo "\nDone. Catalogs generated and structurally validated in: {$plugin_path}languages/\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
