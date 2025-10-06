<?php
/*
Plugin Name: dKip Header
Description: Header mit Logo/Info/Navigation. App-like SVG-Icons, konsistente Modale, Farb-/CI-Optionen, Querlogo, Edge-to-edge und per-Ecke-Radien.
Version: 0.9.0
Author: dKip
Text Domain: dkip
*/
if (!defined('ABSPATH')) { exit; }

define('DKIP_HDR_DIR', plugin_dir_path(__FILE__));
define('DKIP_HDR_URL', plugin_dir_url(__FILE__));
define('DKIP_HDR_VER', '0.9.0');

add_action('init', function() {
  wp_register_style('dkip-header-style',  DKIP_HDR_URL.'assets/css/style.css', [], DKIP_HDR_VER);
  wp_register_style('dkip-header-editor', DKIP_HDR_URL.'assets/css/editor.css', ['dkip-header-style'], DKIP_HDR_VER);
  wp_register_script('dkip-header-frontend', DKIP_HDR_URL.'assets/js/frontend.js', [], DKIP_HDR_VER, true);
  wp_register_script('dkip-header-block', DKIP_HDR_URL.'assets/js/block.js',
    ['wp-blocks','wp-element','wp-components','wp-i18n','wp-block-editor','wp-data'], DKIP_HDR_VER, true);

  register_block_type('dkip/header', [
    'style'          => 'dkip-header-style',
    'editor_style'   => 'dkip-header-editor',
    'view_script'    => 'dkip-header-frontend',
    'editor_script'  => 'dkip-header-block',
    'render_callback'=> 'dkip_hdr_render',
    'attributes'     => [
      // Layout
      'widthPx'   => ['type'=>'number','default'=>360],
      'fullWidth' => ['type'=>'boolean','default'=>true],
      'rootPadX'  => ['type'=>'number','default'=>0],
      'rootPadY'  => ['type'=>'number','default'=>0],
      'centered'  => ['type'=>'boolean','default'=>true],
      'height'    => ['type'=>'number','default'=>56],
      'gap'       => ['type'=>'number','default'=>8],
      'innerPadX' => ['type'=>'number','default'=>10],
      'innerPadY' => ['type'=>'number','default'=>0],

      // Farben global
      'bgColor'       => ['type'=>'string','default'=>'#0b1220'],
      'textColor'     => ['type'=>'string','default'=>'#e5e7eb'],
      'iconColor'     => ['type'=>'string','default'=>'#e5e7eb'],
      'ctrBorderColor'=> ['type'=>'string','default'=>'#1f2937'],
      'ctrBorderWidth'=> ['type'=>'number','default'=>1],
      // Radien (neu je Ecke, alter Gesamtwert bleibt als Fallback)
      'ctrRadius'   => ['type'=>'number','default'=>12],
      'ctrRadiusTL' => ['type'=>'number','default'=>12],
      'ctrRadiusTR' => ['type'=>'number','default'=>12],
      'ctrRadiusBR' => ['type'=>'number','default'=>12],
      'ctrRadiusBL' => ['type'=>'number','default'=>12],
      'ctrShadow'   => ['type'=>'string','default'=>'0 6px 18px rgba(0,0,0,.35)'],

      // Buttons global
      'btnBg'     => ['type'=>'string','default'=>'transparent'],
      'btnColor'  => ['type'=>'string','default'=>'#e5e7eb'],
      'btnBorder' => ['type'=>'string','default'=>'transparent'],
      'btnHoverBg'=> ['type'=>'string','default'=>'rgba(255,255,255,.06)'],
      'btnRadius' => ['type'=>'number','default'=>10],

      // Icons - App-like
      'iconSize'  => ['type'=>'number','default'=>20],
      'icoStroke' => ['type'=>'number','default'=>1.8],
      'icoOpacity'=> ['type'=>'number','default'=>90],
      'icoHover'  => ['type'=>'string','default'=>''],

      // Actions (rechts)
      'actions' => [
        'type'=>'array',
        'default'=>[
          ['mode'=>'link','icon'=>'home','label'=>'Home','url'=>'/','target'=>'standard'],
          ['mode'=>'modal','icon'=>'info','label'=>'Info','contentType'=>'rich','content'=>'<p>Inhalt...</p>','title'=>'Info','closeLabel'=>'Schliessen'],
          ['mode'=>'off','icon'=>'grid','label'=>'Mehr']
        ],
        'items'=>[
          'type'=>'object',
          'properties'=>[
            'mode'=>['type'=>'string'],
            'icon'=>['type'=>'string'],
            'label'=>['type'=>'string'],
            'url'=>['type'=>'string'],
            'target'=>['type'=>'string'],
            'contentType'=>['type'=>'string'],
            'content'=>['type'=>'string'],
            'title'=>['type'=>'string'],
            'closeLabel'=>['type'=>'string']
          ]
        ]
      ],
      'megaItems' => [
        'type'=>'array',
        'default'=>[],
        'items'=>[
          'type'=>'object',
          'properties'=>[
            'label'=>['type'=>'string'],
            'url'=>['type'=>'string'],
            'target'=>['type'=>'string']
          ]
        ]
      ],
      'megaColumns'=>['type'=>'number','default'=>2],
      'megaPosition'=>['type'=>'string','default'=>'right'],
      'megaWidth'=>['type'=>'string','default'=>'min(960px, 95vw)'],
      'megaHeight'=>['type'=>'string','default'=>'min(680px, 90vh)'],
      'megaMinWidth'=>['type'=>'string','default'=>'320px'],
      'megaMaxWidth'=>['type'=>'string','default'=>'95vw'],
      'megaMinHeight'=>['type'=>'string','default'=>'240px'],
      'megaMaxHeight'=>['type'=>'string','default'=>'90vh'],

      // Legacy Order (ausgeblendet im UI, fuer Migration)
      'showHome'     => ['type'=>'boolean','default'=>true],
      'showBack'     => ['type'=>'boolean','default'=>true],
      'showForward'  => ['type'=>'boolean','default'=>true],
      'showHamburger'=> ['type'=>'boolean','default'=>true],
      'order'        => ['type'=>'array','default'=>['home','back','forward','hamburger'],'items'=>['type'=>'string']],

      // Home (legacy)
      'homeMode'  => ['type'=>'string','default'=>'link'],
      'homeUrl'   => ['type'=>'string','default'=>'/'],
      'homeTarget'=> ['type'=>'string','default'=>'standard'],

      // Hamburger (legacy)
      'hambUseInternal'=>['type'=>'boolean','default'=>true],
      'hambLabel'      =>['type'=>'string','default'=>'Menue'],
      'hambUrl'        =>['type'=>'string','default'=>'/'],
      'hambTarget'     =>['type'=>'string','default'=>'standard'],

      // Hamburger - Eintraege (legacy)
      'menuItems' => [
        'type'=>'array',
        'default'=>[
          ['label'=>'Start','url'=>'/','target'=>'standard'],
          ['label'=>'Kontakt','url'=>'/kontakt','target'=>'standard']
        ],
        'items'=>[
          'type'=>'object',
          'properties'=>[
            'label'=>['type'=>'string'],
            'url'=>['type'=>'string'],
            'target'=>['type'=>'string']
          ]
        ]
      ],

      // Hamburger - Styling (legacy overrides)
      'hbBg'    => ['type'=>'string','default'=>''],
      'hbColor' => ['type'=>'string','default'=>''],
      'hbIconBg'=> ['type'=>'string','default'=>''],
      'hbBorder'=> ['type'=>'string','default'=>''],
      'hbBw'    => ['type'=>'number','default'=>0],
      'hbRadius'=> ['type'=>'number','default'=>10],
      'hbPad'   => ['type'=>'number','default'=>8],

      // Info/Universal
      'infoEnabled'     => ['type'=>'boolean','default'=>true],
      'infoMode'        => ['type'=>'string','default'=>'modal'],
      'infoLabel'       => ['type'=>'string','default'=>'Info'],
      'infoTarget'      => ['type'=>'string','default'=>'standard'],
      'infoUrl'         => ['type'=>'string','default'=>'/'],
      'infoContentType' => ['type'=>'string','default'=>'rich'],
      'infoRich'        => ['type'=>'string','default'=>'<p>Inhalt...</p>'],
      'infoHTML'        => ['type'=>'string','default'=>'<p>Inhalt...</p>'],
      'infoClose'       => ['type'=>'string','default'=>'Schliessen'],
      'infoTitle'       => ['type'=>'string','default'=>'Info'],

      // Logo (links)
      'logoEnabled'     => ['type'=>'boolean','default'=>true],
      'logoID'          => ['type'=>'number','default'=>0],
      'logoURL'         => ['type'=>'string','default'=>''],
      'logoAlt'         => ['type'=>'string','default'=>''],
      'logoHeight'      => ['type'=>'number','default'=>28],
      'logoForm'        => ['type'=>'string','default'=>'auto'], // auto|round|square
      'logoRadius'      => ['type'=>'number','default'=>8],
      'logoBg'          => ['type'=>'string','default'=>'transparent'],
      'logoPad'         => ['type'=>'number','default'=>2],
      'logoMode'        => ['type'=>'string','default'=>'modal'],
      'logoHref'        => ['type'=>'string','default'=>'/'],
      'logoTarget'      => ['type'=>'string','default'=>'standard'],
      'logoTitle'       => ['type'=>'string','default'=>'Logo'],
      'logoContentType' => ['type'=>'string','default'=>'rich'],
      'logoRich'        => ['type'=>'string','default'=>'<p>Logo-Content</p>'],
      'logoHTML'        => ['type'=>'string','default'=>'<p>Logo-Content</p>'],
      'logoClose'       => ['type'=>'string','default'=>'Schliessen'],
      'logoMime'        => ['type'=>'string','default'=>''],

      // Firma (Slot neben Logo)
      'companyEnabled'     => ['type'=>'boolean','default'=>false],
      'companyLabel'       => ['type'=>'string','default'=>''],
      'companyMode'        => ['type'=>'string','default'=>'text'], // text|link|modal
      'companyUrl'         => ['type'=>'string','default'=>'/'],
      'companyTarget'      => ['type'=>'string','default'=>'standard'],
      'companyTitle'       => ['type'=>'string','default'=>'Ueber uns'],
      'companyContentType' => ['type'=>'string','default'=>'rich'],
      'companyRich'        => ['type'=>'string','default'=>'<p>Unternehmensinfo</p>'],
      'companyHTML'        => ['type'=>'string','default'=>'<p>Unternehmensinfo</p>'],
      'companyClose'       => ['type'=>'string','default'=>'Schliessen'],

      // Querlogo
      'logoWideID'  => ['type'=>'number','default'=>0],
      'logoWideURL' => ['type'=>'string','default'=>''],
      'logoWideAlt' => ['type'=>'string','default'=>''],
      'logoVariant' => ['type'=>'string','default'=>'square'], // square|wide|auto

      // Modale
      'modalBg'        => ['type'=>'string','default'=>'#0f172a'],
      'modalBackdrop'  => ['type'=>'string','default'=>'rgba(0,0,0,.40)'],
      'modalCloseColor'=> ['type'=>'string','default'=>'#ffffff'],
      'modalW'         => ['type'=>'number','default'=>420],
      'modalH'         => ['type'=>'number','default'=>360],
      'modalPos'       => ['type'=>'string','default'=>'bl'],    // Alt (Kompatibilitaet)
      'modalV'         => ['type'=>'string','default'=>'bottom'],// Neu: top|bottom|center
      'modalIcon'      => ['type'=>'string','default'=>'ghost'],
      'modalHeadBg'    => ['type'=>'string','default'=>'#0f172a'],
      'modalBorder'    => ['type'=>'string','default'=>'rgba(255,255,255,.20)'],
      'modalTitleColor'=> ['type'=>'string','default'=>'#ffffff'],
      'modalRadius'    => ['type'=>'number','default'=>12],
      'modalIconBg'    => ['type'=>'string','default'=>'transparent'],
      'modalIconColor' => ['type'=>'string','default'=>'#ffffff']
    ]
  ]);
});

require_once DKIP_HDR_DIR.'inc/render.php';
