<?php
/**
 * Module « Capsule »
 *
 * - Style « capsule » de la barre de saisie (maquette « Final · Grand écran 1440 px »),
 *   en mode bulle flottante (barre fixée en bas au centre) comme en mode intégré.
 * - Message d'accueil tapé automatiquement dans le champ de saisie (style capsule).
 * - 2 pré-questions réglables dans l'admin : un clic envoie la question au chatbot.
 *
 * Module autonome, prévu pour être recopié dans les autres plugins Fabio :
 * voir assets/capsule/README.md.
 */

if ( !defined( 'ABSPATH' ) ) {
    exit;
}

// Préfixe des options du plugin (seul réglage à changer d'un plugin à l'autre,
// avec le préfixe des fonctions et des classes CSS).
if ( !defined( 'FABIOAI_CAPSULE_OPTION_PREFIX' ) ) {
    define( 'FABIOAI_CAPSULE_OPTION_PREFIX', 'fabioai_chatbot_' );
}

// Nombre de pré-questions proposées dans l'admin.
if ( !defined( 'FABIOAI_CAPSULE_PREQUESTIONS' ) ) {
    define( 'FABIOAI_CAPSULE_PREQUESTIONS', 2 );
}

/**
 * Nom complet d'une option du module.
 */
function fabioai_capsule_option( $name ) {
    return FABIOAI_CAPSULE_OPTION_PREFIX . $name;
}

/**
 * Style de la barre. Depuis la 1.4.0, la capsule est le seul style :
 * l'ancien réglage « Chat bar style » (option bar_style) n'est plus lu.
 */
function fabioai_capsule_get_style() {
    return 'capsule';
}

function fabioai_capsule_is_enabled() {
    return true;
}

/**
 * Icône personnalisée (réglage « Chatbot icon », ancienne icône de la bulle) : URL ou ''.
 */
function fabioai_capsule_get_icon_url() {
    return esc_url( (string) get_option( fabioai_capsule_option( 'bubble_icon' ), '' ) );
}

/**
 * Réglages de design de la capsule : option => valeur par défaut (valeurs de la maquette).
 */
function fabioai_capsule_design_defaults() {
    return [
        'capsule_border_color' => '#E1E4EC',
        'capsule_text_color'   => '#15171C',
        'capsule_chip_bg'      => '#FFFFFF',
        'capsule_radius'       => 32,
        'capsule_launcher_size' => 56,
    ];
}

/**
 * Valeur d'un réglage de design, nettoyée.
 */
function fabioai_capsule_get_design( $name ) {
    $defaults = fabioai_capsule_design_defaults();
    $value = get_option( fabioai_capsule_option( $name ), $defaults[$name] );
    return fabioai_capsule_sanitize_design( $name, $value );
}

function fabioai_capsule_sanitize_design( $name, $value ) {
    $defaults = fabioai_capsule_design_defaults();
    if ( $name === 'capsule_radius' ) {
        if ( !is_numeric( $value ) ) {
            return $defaults[$name];
        }
        return max( 0, min( 40, (int) $value ) );
    }
    if ( $name === 'capsule_launcher_size' ) {
        if ( !is_numeric( $value ) ) {
            return $defaults[$name];
        }
        return max( 48, min( 120, (int) $value ) );
    }
    $value = trim( (string) $value );
    return ( preg_match( '/^#[0-9a-fA-F]{6}$/', $value ) ? $value : $defaults[$name] );
}

/**
 * Variables CSS du design de la capsule, à ajouter dans le bloc :root du plugin.
 * $colors : couleurs du plugin réutilisées par la capsule
 *           (accent = bouton d'envoi, background = fond du chatbot).
 */
function fabioai_capsule_css_vars( array $colors ) {
    $vars = [
        '--fabioai-capsule-accent'        => $colors['accent'] ?? '#2346D6',
        '--fabioai-capsule-panel-bg'      => $colors['background'] ?? '#FFFFFF',
        '--fabioai-capsule-bar-bg'        => $colors['background'] ?? '#FFFFFF',
        '--fabioai-capsule-border-color'  => fabioai_capsule_get_design( 'capsule_border_color' ),
        '--fabioai-capsule-text-color'    => fabioai_capsule_get_design( 'capsule_text_color' ),
        '--fabioai-capsule-chip-bg'       => fabioai_capsule_get_design( 'capsule_chip_bg' ),
        '--fabioai-capsule-radius'        => fabioai_capsule_get_design( 'capsule_radius' ) . 'px',
        '--fabioai-capsule-launcher-size' => fabioai_capsule_get_design( 'capsule_launcher_size' ) . 'px',
        // Arrondi maximal (32) = bouton parfaitement rond, quelle que soit sa taille.
        '--fabioai-capsule-launcher-radius' => ( fabioai_capsule_get_design( 'capsule_radius' ) >= 32 ? '50%' : fabioai_capsule_get_design( 'capsule_radius' ) . 'px' ),
    ];
    $css = '';
    foreach ( $vars as $name => $value ) {
        $css .= '      ' . $name . ': ' . esc_attr( $value ) . ";\n";
    }
    return $css;
}

/**
 * Pré-questions remplies dans l'admin (les champs vides sont ignorés).
 */
function fabioai_capsule_get_prequestions() {
    $questions = [];
    for ( $i = 1; $i <= FABIOAI_CAPSULE_PREQUESTIONS; $i++ ) {
        $value = trim( (string) get_option( fabioai_capsule_option( 'prequestion_' . $i ), '' ) );
        if ( $value !== '' ) {
            $questions[] = $value;
        }
    }
    return $questions;
}

/**
 * Phrases tapées dans le champ de saisie : une par ligne du message d'accueil,
 * en texte brut (les liens HTML éventuels sont retirés).
 */
function fabioai_capsule_get_phrases() {
    $welcome = (string) get_option( fabioai_capsule_option( 'welcome_text' ), '' );
    $lines = preg_split( '/\\r\\n|\\r|\\n/', wp_strip_all_tags( $welcome ) );
    $phrases = [];
    foreach ( $lines as $line ) {
        $line = trim( preg_replace( '/\\s+/u', ' ', html_entity_decode( $line, ENT_QUOTES, 'UTF-8' ) ) );
        if ( $line !== '' ) {
            $phrases[] = $line;
        }
    }
    return array_slice( $phrases, 0, 5 );
}

// ==========================
// RÉGLAGES (ADMIN)
// ==========================
add_action( 'admin_init', function () {
    $group = FABIOAI_CAPSULE_OPTION_PREFIX . 'settings';
    foreach ( fabioai_capsule_design_defaults() as $name => $default ) {
        register_setting( $group, fabioai_capsule_option( $name ), [
            'type'              => ( in_array( $name, ['capsule_radius', 'capsule_launcher_size'], true ) ? 'integer' : 'string' ),
            'default'           => $default,
            'sanitize_callback' => function ( $value ) use ( $name ) {
                return fabioai_capsule_sanitize_design( $name, $value );
            },
        ] );
    }
    for ( $i = 1; $i <= FABIOAI_CAPSULE_PREQUESTIONS; $i++ ) {
        register_setting( $group, fabioai_capsule_option( 'prequestion_' . $i ), [
            'type'              => 'string',
            'default'           => '',
            'sanitize_callback' => function ( $value ) {
                $value = sanitize_text_field( (string) $value );
                return ( function_exists( 'mb_substr' ) ? mb_substr( $value, 0, 120 ) : substr( $value, 0, 120 ) );
            },
        ] );
    }
} );

/**
 * Lignes d'admin du design de la capsule (à placer dans le tableau des couleurs).
 * $color_field_class : classe CSS des champs couleur du plugin (sélecteur de couleur WordPress).
 */
function fabioai_capsule_admin_design_rows( $color_field_class ) {
    $defaults = fabioai_capsule_design_defaults();
    $colors = [
        'capsule_border_color' => ['Capsule border color', 'Border of the capsule bar, the pre-question buttons and the conversation panel.'],
        'capsule_text_color'   => ['Capsule text color', 'Text typed in the capsule bar and text of the pre-question buttons.'],
        'capsule_chip_bg'      => ['Pre-question button color', 'Background of the pre-question buttons.'],
    ];
    foreach ( $colors as $name => $texts ) {
        $option = fabioai_capsule_option( $name );
        echo '<tr>';
        echo '<th scope="row">' . esc_html( $texts[0] ) . '</th>';
        echo '<td>';
        echo '<input type="text" name="' . esc_attr( $option ) . '" value="' . esc_attr( fabioai_capsule_get_design( $name ) ) . '" class="' . esc_attr( $color_field_class ) . '" data-default-color="' . esc_attr( $defaults[$name] ) . '" />';
        echo '<p class="description">' . esc_html( $texts[1] ) . '</p>';
        echo '</td>';
        echo '</tr>';
    }
    $option = fabioai_capsule_option( 'capsule_radius' );
    echo '<tr>';
    echo '<th scope="row">Capsule corner rounding</th>';
    echo '<td>';
    echo '<input type="number" min="0" max="40" step="1" class="small-text" name="' . esc_attr( $option ) . '" value="' . esc_attr( fabioai_capsule_get_design( 'capsule_radius' ) ) . '" /> px';
    echo '<p class="description">32 = fully rounded bar (default). 0 = square corners. The buttons and the conversation panel follow.</p>';
    echo '</td>';
    echo '</tr>';
}

/**
 * Ligne d'admin « Taille du bouton rond » (capsule réduite), à placer sous l'icône.
 */
function fabioai_capsule_admin_launcher_row() {
    $option = fabioai_capsule_option( 'capsule_launcher_size' );
    $value = fabioai_capsule_get_design( 'capsule_launcher_size' );
    echo '<tr>';
    echo '<th scope="row">Round button size</th>';
    echo '<td>';
    echo '<input type="range" min="48" max="120" step="2" value="' . esc_attr( $value ) . '" oninput="this.nextElementSibling.value=this.value" aria-label="Round button size"> ';
    echo '<input type="number" min="48" max="120" step="1" class="small-text" name="' . esc_attr( $option ) . '" value="' . esc_attr( $value ) . '" oninput="this.previousElementSibling.value=this.value"> px';
    echo '<p class="description">Size of the round button shown when the capsule is minimized (floating capsule). 56 = default. The icon grows with it. On phones the button is limited to 72 px.</p>';
    echo '</td>';
    echo '</tr>';
}

/**
 * Ligne d'admin « Adapter à mon thème » (à placer en tête du tableau des couleurs).
 */
function fabioai_capsule_admin_theme_row() {
    echo '<tr>';
    echo '<th scope="row">Match my theme</th>';
    echo '<td>';
    echo '<button type="button" class="button" id="fabioai-capsule-theme-adapt">Match my theme colors</button> ';
    echo '<button type="button" class="button-link" id="fabioai-capsule-theme-undo" hidden>Undo</button>';
    echo '<p class="description" id="fabioai-capsule-theme-status" aria-live="polite">Reads the colors, button style and corner rounding of your home page and fills in the chatbot color settings. Nothing is saved until you click "Save Changes".</p>';
    echo '</td>';
    echo '</tr>';
}

/**
 * Bouton qui affiche ou masque les réglages détaillés (couleurs, dégradé, ombre).
 * Ouvre un <tbody> masqué : placer les lignes de réglages après cet appel,
 * puis appeler fabioai_capsule_admin_toggle_close().
 */
function fabioai_capsule_admin_toggle_open() {
    echo '<tr>';
    echo '<th scope="row">Color settings</th>';
    echo '<td>';
    echo '<button type="button" class="button" id="fabioai-capsule-settings-toggle" aria-expanded="false" aria-controls="fabioai-capsule-settings" data-label-show="Show color settings" data-label-hide="Hide color settings">Show color settings</button>';
    echo '<p class="description">Not happy with the "Match my theme colors" result? You can fine-tune the colors, gradient and shadow here.</p>';
    echo '</td>';
    echo '</tr>';
    echo '</tbody><tbody id="fabioai-capsule-settings" hidden>';
}

function fabioai_capsule_admin_toggle_close() {
    echo '</tbody><tbody>';
}

/**
 * Charge le script « Adapter à mon thème » dans l'admin.
 * $fields : rôle => nom du champ du plugin. Rôles possibles :
 *   accent, bubble, border, background, userBg, botBg, button,
 *   capsuleBorder, capsuleText, chipBg, radius.
 */
function fabioai_capsule_admin_enqueue( $base_url, $base_path, array $fields ) {
    wp_enqueue_script(
        'fabioai-capsule-theme',
        $base_url . 'assets/capsule/theme-adapt.js',
        ['jquery', 'wp-color-picker'],
        filemtime( $base_path . 'assets/capsule/theme-adapt.js' ),
        true
    );
    wp_localize_script( 'fabioai-capsule-theme', 'fabioaiCapsuleTheme', [
        'homeUrl' => home_url( '/' ),
        'fields'  => $fields,
        'theme'   => fabioai_capsule_get_theme_json_colors(),
        'texts'   => [
            'working' => 'Reading your theme…',
            'done'    => 'Colors filled from your theme. Click "Save Changes" to apply them, or "Show color settings" to fine-tune them first.',
            'partial' => 'Your home page could not be read. Colors were filled from your theme settings only: check them, then click "Save Changes".',
            'failed'  => 'Your theme colors could not be read. Please set the colors by hand.',
            'undone'  => 'Previous colors restored.',
        ],
    ] );
}

/**
 * Couleurs déclarées par le thème (theme.json / styles globaux, thèmes blocs
 * et thèmes classiques qui ont un theme.json). Utilisées si la page d'accueil
 * ne peut pas être lue. Les valeurs peuvent être des références à la palette.
 */
function fabioai_capsule_get_theme_json_colors() {
    if ( !function_exists( 'wp_get_global_styles' ) || !function_exists( 'wp_get_global_settings' ) ) {
        return [];
    }
    $palette = [];
    $settings = wp_get_global_settings( ['color', 'palette'] );
    foreach ( ['theme', 'default', 'custom'] as $origin ) {
        if ( !empty( $settings[$origin] ) && is_array( $settings[$origin] ) ) {
            foreach ( $settings[$origin] as $entry ) {
                if ( isset( $entry['slug'], $entry['color'] ) && !isset( $palette[$entry['slug']] ) ) {
                    $palette[$entry['slug']] = $entry['color'];
                }
            }
        }
    }
    $styles = wp_get_global_styles();
    $get = function ( $path ) use ( $styles ) {
        $node = $styles;
        foreach ( $path as $key ) {
            if ( !is_array( $node ) || !isset( $node[$key] ) ) {
                return '';
            }
            $node = $node[$key];
        }
        return ( is_string( $node ) ? $node : '' );
    };
    return [
        'palette'      => $palette,
        'background'   => $get( ['color', 'background'] ),
        'text'         => $get( ['color', 'text'] ),
        'link'         => $get( ['elements', 'link', 'color', 'text'] ),
        'button'       => $get( ['elements', 'button', 'color', 'background'] ),
        'buttonRadius' => $get( ['elements', 'button', 'border', 'radius'] ),
    ];
}

/**
 * Lignes d'admin des pré-questions (à placer sous le message d'accueil).
 */
function fabioai_capsule_admin_prequestion_rows() {
    for ( $i = 1; $i <= FABIOAI_CAPSULE_PREQUESTIONS; $i++ ) {
        $name = fabioai_capsule_option( 'prequestion_' . $i );
        echo '<tr>';
        echo '<th scope="row">Pre-question ' . (int) $i . '</th>';
        echo '<td>';
        echo '<input type="text" class="regular-text" maxlength="120" name="' . esc_attr( $name ) . '" value="' . esc_attr( get_option( $name, '' ) ) . '">';
        if ( $i === FABIOAI_CAPSULE_PREQUESTIONS ) {
            echo '<p class="description">Shown as buttons above the chat bar. One click sends the question to the chatbot. Leave a field empty to hide its button.</p>';
        }
        echo '</td>';
        echo '</tr>';
    }
}

// ==========================
// FRONT
// ==========================

/**
 * Charge le CSS et le JS du module. À appeler depuis la fonction d'enqueue du plugin,
 * AVANT le script principal. Retourne le handle du script, à mettre en dépendance
 * du script principal.
 */
function fabioai_capsule_enqueue( $base_url, $base_path, $main_style_handle ) {
    wp_enqueue_style(
        'fabioai-capsule',
        $base_url . 'assets/capsule/capsule.css',
        [$main_style_handle],
        filemtime( $base_path . 'assets/capsule/capsule.css' )
    );
    wp_register_script(
        'fabioai-capsule',
        $base_url . 'assets/capsule/capsule.js',
        [],
        filemtime( $base_path . 'assets/capsule/capsule.js' ),
        true
    );
    return 'fabioai-capsule';
}

/**
 * Données transmises au JS.
 */
function fabioai_capsule_get_front_data() {
    return [
        'style'        => fabioai_capsule_get_style(),
        'phrases'      => fabioai_capsule_get_phrases(),
        'prequestions' => fabioai_capsule_get_prequestions(),
    ];
}

/**
 * Boutons des pré-questions ('' si aucune n'est remplie).
 */
function fabioai_capsule_render_chips() {
    $questions = fabioai_capsule_get_prequestions();
    if ( empty( $questions ) ) {
        return '';
    }
    $html = '<div class="fabioai-capsule-chips">';
    foreach ( $questions as $question ) {
        $html .= '<button type="button" class="fabioai-capsule-chip" data-question="' . esc_attr( $question ) . '">' . esc_html( $question ) . '</button>';
    }
    $html .= '</div>';
    return $html;
}

/**
 * Capsule complète : panneau de conversation, pré-questions, barre de saisie.
 *
 * $args :
 * - panel    (string) HTML de la conversation (zone de messages, etc.), fourni par le plugin.
 * - fixed    (bool)   true : barre fixée en bas au centre de l'écran (remplace la bulle).
 * - form_id  (string) id du formulaire.
 * - input_id (string) id du champ de saisie.
 */
function fabioai_capsule_render( array $args ) {
    $args = wp_parse_args( $args, [
        'panel'    => '',
        'fixed'    => false,
        'form_id'  => 'fabioai-capsule-form',
        'input_id' => 'fabioai-capsule-input',
    ] );
    $phrases = fabioai_capsule_get_phrases();
    $placeholder = ( !empty( $phrases ) ? $phrases[0] : 'Your question' );
    $classes = 'fabioai-capsule' . (( $args['fixed'] ? ' fabioai-capsule-fixed' : '' ));
    $icon_url = fabioai_capsule_get_icon_url();
    $chat_icon = ( $icon_url !== '' ? '<img class="fabioai-capsule-icon" src="' . esc_attr( $icon_url ) . '" alt="" aria-hidden="true">' : '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"></path></svg>' );
    ob_start();
    ?>
    <div class="<?php echo esc_attr( $classes ); ?>" data-fabioai-capsule>
      <div class="fabioai-capsule-panel" hidden>
        <?php echo $args['panel']; // HTML fourni par le gabarit du plugin. ?>
      </div>
      <div class="fabioai-capsule-dock">
      <?php echo fabioai_capsule_render_chips(); ?>
      <form id="<?php echo esc_attr( $args['form_id'] ); ?>" class="fabioai-capsule-bar">
        <button type="button" class="fabioai-capsule-toggle" aria-label="Show conversation" aria-expanded="false"><?php echo $chat_icon; ?></button>
        <label for="<?php echo esc_attr( $args['input_id'] ); ?>" class="fabioai-capsule-sr">Your question</label>
        <input
          type="text"
          id="<?php echo esc_attr( $args['input_id'] ); ?>"
          class="fabioai-capsule-input"
          placeholder="<?php echo esc_attr( $placeholder ); ?>"
          autocomplete="off"
          required
        />
        <button type="button" class="fabioai-capsule-close" aria-label="Close"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"></path></svg></button>
        <button type="submit" class="fabioai-capsule-send" aria-label="Send message"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 19V5M6 11l6-6 6 6"></path></svg></button>
      </form>
      </div>
      <?php if ( $args['fixed'] ) : ?>
        <button type="button" class="fabioai-capsule-launcher" aria-label="Open chatbot" hidden><?php echo $chat_icon; ?></button>
      <?php endif; ?>
    </div>
    <?php
    return ob_get_clean();
}
