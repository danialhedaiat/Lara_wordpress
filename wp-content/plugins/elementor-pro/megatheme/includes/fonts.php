<?php
defined('ABSPATH') || exit ("no access");
/**
 * Add Font Group
 */
add_filter( 'elementor/fonts/groups', function( $font_groups ) {
    return ['MEGATHEME'=>'فونت های فارسی']+$font_groups;
} );

/**
 * Add Group Fonts
 */
add_filter( 'elementor/fonts/additional_fonts', function( $additional_fonts ) {
    $font_list=__DIR__.'/fonts/font_list.php';
    if (!file_exists($font_list)) megatheme_font_importer();
    $font_list=maybe_unserialize(file_get_contents($font_list));
    foreach (array_keys($font_list) as $font){
        $additional_fonts[$font]= 'MEGATHEME';
    }
    return $additional_fonts;
} );

function megatheme_font_importer(){
    $font_list=__DIR__.'/fonts/font_list.php';

        $files = array();
        foreach (glob(__DIR__."/fonts/*/*.css") as $file) {
            // Skip fontface.css when font-face.css also exists in the same folder
            if (basename($file) === 'fontface.css' && file_exists(dirname($file).'/font-face.css')) continue;
            $files[] = $file;
        }

        // Sort so each font appears first, immediately followed by its variants
        $font_order = array_flip([
            'anjoman','anjoman-condensed','anjoman-fanum','anjoman-condensed-fanum',
            'anjoman-noen','anjoman-condensed-noen','anjoman-variable',
            'anjoman-dota','anjoman-condensed-dota','anjoman-dotb','anjoman-condensed-dotb',
            'anjoman-dotc','anjoman-condensed-dotc',
            'aria','aria-fanum','aria-noen',
            'dana','dana-fanum','dana-noen',
            'farhang2','farhang2-fanum','farhang2dot1','farhang2dot1-fanum',
            'iransansx','iransansx-fanum','iransansx-noen',
            'iransansx-dot4','iransansx-dot4-fanum','iransansx-dot4-noen',
            'iransharp','iransharp-fanum',
            'iranyekanx','iranyekanx-fanum','iranyekanx-noen','iranyekanx-fanum-variable',
            'kalameh','kalameh-fanum','kalameh-noen',
            'noora','noora-fanum','noora-variable','noora-fanum-variable',
            'noora-ds1','noora-ds2','noora-ds3',
            'pelak','pelak-fanum','pelak-noen',
            'peyda','peyda-fanum','peyda-noen',
            'vazirmatn','vazirmatn-fanum',
            'vazirmatn-fd','vazirmatn-fd-nl','vazirmatn-nl',
            'vazirmatn-ui','vazirmatn-ui-fd-nl','vazirmatn-ui-nl',
            'vazirmatn-rd','vazirmatn-rd-fd','vazirmatn-rd-fd-nl','vazirmatn-rd-nl',
            'vazirmatn-rd-ui','vazirmatn-rd-ui-fd','vazirmatn-rd-ui-fd-nl','vazirmatn-rd-ui-nl',
        ]);
        usort($files, function($a, $b) use ($font_order) {
            $a_pos = $font_order[basename(dirname($a))] ?? PHP_INT_MAX;
            $b_pos = $font_order[basename(dirname($b))] ?? PHP_INT_MAX;
            return $a_pos === $b_pos ? strcmp($a, $b) : $a_pos - $b_pos;
        });

        $fonts=[];
        $style='';
        if (count($files)){
            foreach ($files as $file){
                $file_content=file_get_contents($file);
                preg_match('/font-family ?:([^;]*);/',$file_content,$find_fonts);
                if (!isset($find_fonts[1])) continue;
                $url=str_replace(['\\','//'],'/',str_replace(__DIR__,ELEMENTOR_PRO_URL . 'megatheme/includes',$file));
                $fonts[trim($find_fonts[1],' "\'')]=trim($url,' ');
                $dir=trim(str_replace(dirname(dirname($file)),'',dirname($file)),' \/') ;
                $file_content=preg_replace('/(url ?\( ?.)/',"$1".$dir.'/',$file_content);
                $style.=$file_content;
            }
        }
        $fonts=array_unique($fonts);
        file_put_contents($font_list,serialize($fonts));
        file_put_contents(__DIR__.'/fonts/font.css',$style);

}
add_action('elementor/frontend/after_enqueue_styles', function() {
    wp_enqueue_style( 'megatheme-font', ELEMENTOR_PRO_URL . 'megatheme/includes/fonts.css' );
});


// Makes IRANYekanX (incl. the Variable font) LOADABLE in the editor, the preview
// iframe, the frontend and the Elementor app. This only declares the @font-face —
// it does NOT force the font onto anything, so the preview iframe keeps rendering
// the real page with the user's chosen fonts.
function custom_elementor_editor_font() {
    wp_enqueue_style(
        'custom-elementor-editor-font',
        ELEMENTOR_PRO_URL . 'megatheme/includes/fonts/iranyekanx/fontface.css',
        null
    );
}

add_action( 'elementor/editor/after_enqueue_styles', 'custom_elementor_editor_font' );
add_action( 'elementor/preview/enqueue_styles', 'custom_elementor_editor_font' );
add_action( 'elementor/frontend/after_enqueue_styles', 'custom_elementor_editor_font' );

/**
 * Force IRANYekanX Variable across the ENTIRE Elementor editor/app UI — the left
 * panel, top bar, navigator, template library, finder, context menus and every
 * MUI portal (dropdowns/tooltips/modals render at <body> level, outside the panel).
 *
 * Runs ONLY in the editor top window and the Elementor app — NEVER in the preview
 * iframe or on the frontend — so page content keeps the user's chosen fonts.
 * All known icon fonts (eicons, Font Awesome, dashicons) are excluded so icons
 * never turn into boxes.
 */
function megatheme_editor_ui_font() {
    $stack = "'IRANYekanX Variable', 'IRANYekanX', 'Tahoma', sans-serif";
    $not   = ':not(i)'
           . ':not([class*="eicon"])'
           . ':not([class*="fa-"]):not(.fa):not(.fas):not(.far):not(.fab):not(.fal):not(.fad)'
           . ':not([class*="dashicons"])'
           // keep the code/CSS editors monospace
           . ':not(code):not(pre):not(kbd):not([class*="CodeMirror"]):not([class*="ace_"])';
    $css = "
:root {
    --e-a-font-family: {$stack};
    --e-editor-font-family: {$stack};
}
body {$not},
body *{$not} {
    font-family: {$stack} !important;
}
/* Editor loading splash title */
.elementor-loading-title {
    font-family: {$stack} !important;
    color: var(--e-a-color-txt);
    font-size: 24px;
    font-weight: 500;
    /*letter-spacing: 7px; */
    text-align: center;
    text-indent: 0px;
    text-transform: uppercase;
    width: 100%;
}
";
    wp_register_style( 'megatheme-editor-ui-font', false );
    wp_enqueue_style( 'megatheme-editor-ui-font' );
    wp_add_inline_style( 'megatheme-editor-ui-font', $css );
}

// Editor top window (panel + top bar + navigator + portals) — NOT the preview iframe.
add_action( 'elementor/editor/after_enqueue_styles', 'megatheme_editor_ui_font' );


add_action('elementor/app/init', function() {
    wp_enqueue_style(
        'custom-iran-yekanx-font',
        ELEMENTOR_PRO_URL . 'megatheme/includes/fonts/iranyekanx/fontface.css'
    );
    megatheme_editor_ui_font();
});

add_action('admin_enqueue_scripts', function($hook) {
    if ($hook === 'toplevel_page_elementor-app' || (isset($_GET['page']) && $_GET['page']==='elementor-app')) {
        wp_enqueue_style(
            'custom-iran-yekanx-font',
            ELEMENTOR_PRO_URL . 'megatheme/includes/fonts/iranyekanx/fontface.css'
        );
        megatheme_editor_ui_font();
    }
});