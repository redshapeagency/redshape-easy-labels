<?php
/**
 * Build-time language catalog generator for REDSHAPE Easy Labels.
 *
 * The generated WordPress .po/.mo catalogs are committed and bundled with the
 * plugin. They use the standard GNU gettext format, but this helper does not
 * claim to extract the plugin's custom translation wrappers automatically.
 *
 * Usage during development:
 *   php bin/generate-languages.php
 *
 * @package Redshape_Easylabels
 * @since   1.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Redshape_Easylabels_Language_Generator {

    /** Text domain used by the plugin. */
    const TEXT_DOMAIN = 'redshape-easy-labels';

    /** Locales with bundled catalogs. */
    const LOCALES = array(
        'it_IT',
        'en_US',
        'fr_FR',
        'de_DE',
        'es_ES',
        'ru_RU',
        'zh_CN',
        'ja_JP',
        'ko_KR',
        'hi_IN',
    );

    /**
     * Locale metadata used in PO and MO headers.
     *
     * @var array
     */
    private static $locale_metadata = array(
        'it_IT' => array(
            'team'         => 'Italian',
            'nplurals'     => 2,
            'plural_forms' => 'nplurals=2; plural=n != 1;',
        ),
        'en_US' => array(
            'team'         => 'English (United States)',
            'nplurals'     => 2,
            'plural_forms' => 'nplurals=2; plural=n != 1;',
        ),
        'fr_FR' => array(
            'team'         => 'French (France)',
            'nplurals'     => 2,
            'plural_forms' => 'nplurals=2; plural=n > 1;',
        ),
        'de_DE' => array(
            'team'         => 'German',
            'nplurals'     => 2,
            'plural_forms' => 'nplurals=2; plural=n != 1;',
        ),
        'es_ES' => array(
            'team'         => 'Spanish (Spain)',
            'nplurals'     => 2,
            'plural_forms' => 'nplurals=2; plural=n != 1;',
        ),
        'ru_RU' => array(
            'team'         => 'Russian',
            'nplurals'     => 3,
            'plural_forms' => 'nplurals=3; plural=(n%10==1 && n%100!=11 ? 0 : n%10>=2 && n%10<=4 && (n%100<10 || n%100>=20) ? 1 : 2);',
        ),
        'zh_CN' => array(
            'team'         => 'Chinese (China)',
            'nplurals'     => 1,
            'plural_forms' => 'nplurals=1; plural=0;',
        ),
        'ja_JP' => array(
            'team'         => 'Japanese',
            'nplurals'     => 1,
            'plural_forms' => 'nplurals=1; plural=0;',
        ),
        'ko_KR' => array(
            'team'         => 'Korean',
            'nplurals'     => 1,
            'plural_forms' => 'nplurals=1; plural=0;',
        ),
        'hi_IN' => array(
            'team'         => 'Hindi',
            'nplurals'     => 2,
            'plural_forms' => 'nplurals=2; plural=n != 1;',
        ),
    );

    /**
     * Generate bundled catalogs for every supported locale.
     *
     * @return bool True only when every locale was generated successfully.
     */
    public static function generate_all() {
        $success = true;

        foreach ( self::LOCALES as $locale ) {
            $translations = self::get_merged_translations( $locale );
            $plurals      = self::get_plural_translations( $locale );

            if ( empty( $translations ) || ! self::generate( $locale, $translations, $plurals ) ) {
                $success = false;
            }
        }

        return $success;
    }

    /**
     * Generate a PO/MO pair for one locale.
     *
     * @param string $locale       WordPress locale, for example it_IT.
     * @param array  $translations Singular msgid => msgstr pairs.
     * @param array  $plurals      Plural records keyed by singular msgid.
     * @return bool
     */
    public static function generate( $locale, array $translations, array $plurals = array() ) {
        if ( ! isset( self::$locale_metadata[ $locale ] ) || ! self::validate_catalog_data( $locale, $translations, $plurals ) ) {
            return false;
        }

        $dir = REDSHAPE_EASYLABELS_PLUGIN_PATH . 'languages/';
        if ( ! file_exists( $dir ) && ! wp_mkdir_p( $dir ) ) {
            return false;
        }

        $base       = $dir . self::TEXT_DOMAIN . '-' . $locale;
        $po_content = self::build_po_content( $locale, $translations, $plurals );
        $mo_content = self::build_mo_content( $locale, $translations, $plurals );
        $po_ok      = false !== file_put_contents( $base . '.po', $po_content );
        $mo_ok      = false !== file_put_contents( $base . '.mo', $mo_content );

        return $po_ok && $mo_ok && self::validate_generated_files( $locale );
    }

    /**
     * Check that the bundled files exist and have structurally valid headers.
     *
     * @param string $locale WordPress locale.
     * @return bool
     */
    public static function validate_generated_files( $locale ) {
        if ( ! isset( self::$locale_metadata[ $locale ] ) ) {
            return false;
        }

        $base = REDSHAPE_EASYLABELS_PLUGIN_PATH . 'languages/' . self::TEXT_DOMAIN . '-' . $locale;
        $po   = file_exists( $base . '.po' ) ? file_get_contents( $base . '.po' ) : false;
        $mo   = file_exists( $base . '.mo' ) ? file_get_contents( $base . '.mo' ) : false;

        if ( false === $po || false === $mo || strlen( $mo ) < 28 ) {
            return false;
        }

        $header = unpack( 'Vmagic/Vrevision/Vcount/Voriginals/Vtranslations/Vhash_size/Vhash_offset', substr( $mo, 0, 28 ) );
        if ( ! is_array( $header ) || 0x950412de !== $header['magic'] || 0 !== $header['revision'] || $header['count'] < 1 ) {
            return false;
        }

        $table_bytes = $header['count'] * 8;
        if ( $header['originals'] + $table_bytes > strlen( $mo ) || $header['translations'] + $table_bytes > strlen( $mo ) ) {
            return false;
        }

        return false !== strpos( $po, 'Language: ' . $locale . '\\n' )
            && false !== strpos( $po, 'Plural-Forms: ' . self::$locale_metadata[ $locale ]['plural_forms'] . '\\n' );
    }

    /**
     * Check translation and plural shapes before writing files.
     *
     * @param string $locale       WordPress locale.
     * @param array  $translations Singular translations.
     * @param array  $plurals      Plural translations.
     * @return bool
     */
    private static function validate_catalog_data( $locale, array $translations, array $plurals ) {
        foreach ( $translations as $msgid => $msgstr ) {
            if ( ! is_string( $msgid ) || '' === $msgid || ! is_string( $msgstr ) || '' === $msgstr ) {
                return false;
            }
        }

        $expected_forms = self::$locale_metadata[ $locale ]['nplurals'];
        foreach ( $plurals as $singular => $plural ) {
            if (
                ! is_string( $singular )
                || '' === $singular
                || ! is_array( $plural )
                || empty( $plural['plural'] )
                || ! is_string( $plural['plural'] )
                || ! isset( $plural['translations'] )
                || ! is_array( $plural['translations'] )
                || $expected_forms !== count( $plural['translations'] )
            ) {
                return false;
            }

            foreach ( $plural['translations'] as $translation ) {
                if ( ! is_string( $translation ) || '' === $translation ) {
                    return false;
                }
            }
        }

        return true;
    }

    /** Return all singular translations for a locale. */
    private static function get_merged_translations( $locale ) {
        if ( ! class_exists( 'Redshape_Easylabels_I18n' ) ) {
            return array();
        }

        return method_exists( 'Redshape_Easylabels_I18n', 'get_catalog_translations' )
            ? Redshape_Easylabels_I18n::get_catalog_translations( $locale )
            : Redshape_Easylabels_I18n::get_translations( $locale );
    }

    /** Return plural records for a locale. */
    private static function get_plural_translations( $locale ) {
        return class_exists( 'Redshape_Easylabels_I18n' )
            && method_exists( 'Redshape_Easylabels_I18n', 'get_plural_translations' )
            ? Redshape_Easylabels_I18n::get_plural_translations( $locale )
            : array();
    }

    /** Build the PO header shared with the binary catalog. */
    private static function build_metadata( $locale ) {
        $metadata = self::$locale_metadata[ $locale ];

        return 'Project-Id-Version: REDSHAPE Easy Labels' . "\n"
            . 'Report-Msgid-Bugs-To: https://wordpress.org/support/plugin/redshape-easy-labels/' . "\n"
            . 'PO-Revision-Date: 2026-08-14 00:00+0000' . "\n"
            . 'Last-Translator: REDSHAPE Translation Team' . "\n"
            . 'Language: ' . $locale . "\n"
            . 'Language-Team: ' . $metadata['team'] . "\n"
            . 'MIME-Version: 1.0' . "\n"
            . 'Content-Type: text/plain; charset=UTF-8' . "\n"
            . 'Content-Transfer-Encoding: 8bit' . "\n"
            . 'Plural-Forms: ' . $metadata['plural_forms'] . "\n"
            . 'X-Domain: ' . self::TEXT_DOMAIN . "\n"
            . 'X-Generator: Easy Labels build-time catalog generator' . "\n";
    }

    /** Build a deterministic, human-readable PO catalog. */
    private static function build_po_content( $locale, array $translations, array $plurals ) {
        $out  = '# REDSHAPE Easy Labels - ' . $locale . " translation\n";
        $out .= "# This file is distributed under the same license as the plugin.\n#\n";
        $out .= "msgid \"\"\nmsgstr \"\"\n";

        foreach ( explode( "\n", rtrim( self::build_metadata( $locale ), "\n" ) ) as $line ) {
            $out .= self::po_escape( $line . "\n" ) . "\n";
        }
        $out .= "\n";

        $plural_keys = array();
        foreach ( $plurals as $singular => $plural ) {
            $plural_keys[ $singular ]          = true;
            $plural_keys[ $plural['plural'] ] = true;
        }

        ksort( $translations, SORT_STRING );
        foreach ( $translations as $msgid => $msgstr ) {
            if ( isset( $plural_keys[ $msgid ] ) ) {
                continue;
            }
            if ( self::has_printf_placeholder( $msgid ) ) {
                $out .= "#, php-format\n";
            }
            $out .= 'msgid ' . self::po_escape( $msgid ) . "\n";
            $out .= 'msgstr ' . self::po_escape( $msgstr ) . "\n\n";
        }

        ksort( $plurals, SORT_STRING );
        foreach ( $plurals as $singular => $plural ) {
            if ( self::has_printf_placeholder( $singular ) || self::has_printf_placeholder( $plural['plural'] ) ) {
                $out .= "#, php-format\n";
            }
            $out .= 'msgid ' . self::po_escape( $singular ) . "\n";
            $out .= 'msgid_plural ' . self::po_escape( $plural['plural'] ) . "\n";
            foreach ( $plural['translations'] as $index => $translation ) {
                $out .= 'msgstr[' . $index . '] ' . self::po_escape( $translation ) . "\n";
            }
            $out .= "\n";
        }

        return $out;
    }

    /** Escape one PO string. */
    private static function po_escape( $string ) {
        $string = str_replace( '\\', '\\\\', $string );
        $string = str_replace( '"', '\\"', $string );
        $string = str_replace( "\n", '\\n', $string );
        $string = str_replace( "\r", '\\r', $string );
        $string = str_replace( "\t", '\\t', $string );
        return '"' . $string . '"';
    }

    /** Determine whether gettext should mark an entry as php-format. */
    private static function has_printf_placeholder( $string ) {
        return 1 === preg_match( '/%(?:[0-9]+\\$)?[-+0-9.]*[bcdeEfFgGosuxX]/', $string );
    }

    /** Build a sorted GNU gettext MO catalog with plural entries. */
    private static function build_mo_content( $locale, array $translations, array $plurals ) {
        $entries = array( '' => self::build_metadata( $locale ) );
        $plural_keys = array();

        foreach ( $plurals as $singular => $plural ) {
            $plural_keys[ $singular ]          = true;
            $plural_keys[ $plural['plural'] ] = true;
            $entries[ $singular . "\0" . $plural['plural'] ] = implode( "\0", $plural['translations'] );
        }

        foreach ( $translations as $msgid => $msgstr ) {
            if ( ! isset( $plural_keys[ $msgid ] ) ) {
                $entries[ $msgid ] = $msgstr;
            }
        }

        ksort( $entries, SORT_STRING );
        $msgids  = array_keys( $entries );
        $msgstrs = array_values( $entries );
        $count   = count( $entries );
        $strings_start = 28 + $count * 16;
        $original_table = '';
        $original_data  = '';
        $offset         = $strings_start;

        foreach ( $msgids as $msgid ) {
            $length          = strlen( $msgid );
            $original_table .= pack( 'VV', $length, $offset );
            $original_data  .= $msgid . "\0";
            $offset         += $length + 1;
        }

        $translation_table = '';
        $translation_data  = '';
        foreach ( $msgstrs as $msgstr ) {
            $length             = strlen( $msgstr );
            $translation_table .= pack( 'VV', $length, $offset );
            $translation_data  .= $msgstr . "\0";
            $offset            += $length + 1;
        }

        return pack( 'V7', 0x950412de, 0, $count, 28, 28 + $count * 8, 0, 28 + $count * 16 )
            . $original_table
            . $translation_table
            . $original_data
            . $translation_data;
    }
}
