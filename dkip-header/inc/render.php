<?php
if (!defined('ABSPATH')) { exit; }

function dkip_hdr_svg($name, $size = 20){
  if ($name === 'none' || $name === '' || $name === false) {
    return '';
  }
  $size = max(12, intval($size));
  $svgMap = [
    'home'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5l9-7 9 7V21h-6v-6h-6v6H3z"/></svg>',
    'info'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/></svg>',
    'grid'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/></svg>',
    'link'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.07 7.07l2.12-2.12a5 5 0 0 0-7.07-7.07"/><path d="M14 11a5 5 0 0 0-7.07-7.07L4.81 6.05A5 5 0 0 0 11.88 13"/></svg>',
    'external' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3h7v7"/><path d="M10 14l11-11"/><path d="M21 13v7a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h7"/></svg>',
    'star'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l2.79 6.26L21.5 10l-4.75 4.13L18.18 21 12 17.77 5.82 21l1.43-6.87L2.5 10l6.71-.74L12 3z"/></svg>',
    'user'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 12a5 5 0 1 0-5-5 5 5 0 0 0 5 5z"/><path d="M4 21v-1a7 7 0 0 1 14 0v1"/></svg>',
    'mail'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1z"/><path d="M4 7l8 6 8-6"/></svg>',
    'calendar'=> '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4"/><path d="M8 3v4"/><path d="M3 11h18"/></svg>',
    'chat'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a7.5 7.5 0 0 1-7.5 7.5H11l-4 3v-3H6a7.5 7.5 0 0 1 0-15h7.5A7.5 7.5 0 0 1 21 11.5z"/></svg>',
    'bell'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 16v-5a6 6 0 1 0-12 0v5L4 18v1h16v-1z"/><path d="M9 21a3 3 0 0 0 6 0"/></svg>',
    'bookmark' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3h12v18l-6-3-6 3z"/></svg>',
    'phone'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h3l2 5-2 1a12 12 0 0 0 6 6l1-2 5 2v3a2 2 0 0 1-2 2 16 16 0 0 1-16-16 2 2 0 0 1 2-2z"/></svg>',
    'close'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>'
  ];
  $key = isset($svgMap[$name]) ? $name : 'info';
  return '<span class="dkip-ico" style="width:'.$size.'px;height:'.$size.'px">'.$svgMap[$key].'</span>';
}

function dkip_bool($v){ return !empty($v) && $v !== 'false' && $v !== '0'; }
function dkip_arr($a, $fb = []){ return (is_array($a) && $a) ? array_values($a) : $fb; }

function dkip_hdr_sanitize_dimension($value, $fallback){
  $value = is_string($value) ? trim($value) : '';
  if ($value === '') { return $fallback; }
  if (!preg_match('/^[0-9A-Za-z\s\.%\-\+,()\/]*$/', $value)) { return $fallback; }
  return $value;
}

function dkip_hdr_actions_defaults(){
  return [
    ['mode'=>'link','icon'=>'home','label'=>'Home','url'=>'/','target'=>'standard'],
    ['mode'=>'modal','icon'=>'info','label'=>'Info','contentType'=>'rich','content'=>'<p>Inhalt...</p>','title'=>'Info','closeLabel'=>'Schliessen'],
    ['mode'=>'off','icon'=>'grid','label'=>'Mehr']
  ];
}

function dkip_hdr_normalize_action($slot, $fallback){
  $slot = is_array($slot) ? $slot : [];
  $normalized = array_merge($fallback, $slot);
  $mode = isset($normalized['mode']) ? $normalized['mode'] : $fallback['mode'];
  $mode = in_array($mode, ['link','modal','mega','off'], true) ? $mode : 'off';
  $normalized['mode'] = $mode;

  $icon = isset($normalized['icon']) ? sanitize_key($normalized['icon']) : $fallback['icon'];
  if ($icon === '') { $icon = $fallback['icon']; }
  if ($icon === null) { $icon = 'info'; }
  $normalized['icon'] = $icon;

  $label = isset($normalized['label']) ? wp_strip_all_tags($normalized['label']) : '';
  $normalized['label'] = $label;

  $url = isset($normalized['url']) ? $normalized['url'] : ($fallback['url'] ?? '');
  $normalized['url'] = $url;

  $target = isset($normalized['target']) && $normalized['target'] === 'blank' ? 'blank' : 'standard';
  $normalized['target'] = $target;

  $contentType = isset($normalized['contentType']) && $normalized['contentType'] === 'html' ? 'html' : 'rich';
  $normalized['contentType'] = $contentType;

  $content = isset($normalized['content']) ? $normalized['content'] : ($fallback['content'] ?? '');
  $normalized['content'] = $content;

  $title = isset($normalized['title']) && $normalized['title'] !== '' ? wp_strip_all_tags($normalized['title']) : ($label !== '' ? $label : __('Modal','dkip'));
  $normalized['title'] = $title;

  $close = isset($normalized['closeLabel']) && $normalized['closeLabel'] !== '' ? wp_strip_all_tags($normalized['closeLabel']) : __('Schliessen','dkip');
  $normalized['closeLabel'] = $close;

  return $normalized;
}

function dkip_hdr_prepare_mega_items($items){
  $items = is_array($items) ? $items : [];
  $out = [];
  foreach ($items as $it) {
    if (!is_array($it)) { continue; }
    $label = isset($it['label']) ? wp_strip_all_tags($it['label']) : '';
    $url   = isset($it['url']) ? $it['url'] : '';
    $target = (isset($it['target']) && $it['target'] === 'blank') ? 'blank' : 'standard';
    if ($label === '' && $url === '') { continue; }
    $out[] = [
      'label' => $label,
      'url' => $url,
      'target' => $target,
    ];
  }
  return $out;
}

function dkip_hdr_migrate_legacy_actions($a, $defaults){
  $actions = $defaults;
  foreach ($actions as $idx => $slot) {
    $actions[$idx] = dkip_hdr_normalize_action(['mode'=>'off'], $slot);
  }

  if (dkip_bool($a['showHome']) && (isset($a['homeMode']) ? $a['homeMode'] : 'link') === 'link') {
    $slot = $defaults[0];
    $slot['mode'] = 'link';
    $slot['url'] = !empty($a['homeUrl']) ? $a['homeUrl'] : '/';
    $slot['target'] = (isset($a['homeTarget']) && $a['homeTarget'] === 'blank') ? 'blank' : 'standard';
    $actions[0] = dkip_hdr_normalize_action($slot, $defaults[0]);
  }

  if (dkip_bool($a['showHamburger'])) {
    $slot = $defaults[1];
    $slot['icon'] = 'grid';
    $slot['label'] = !empty($a['hambLabel']) ? $a['hambLabel'] : ($slot['label'] ?: __('Menue','dkip'));
    if (dkip_bool($a['hambUseInternal'])) {
      $slot['mode'] = 'mega';
    } else {
      $slot['mode'] = 'link';
      $slot['url'] = !empty($a['hambUrl']) ? $a['hambUrl'] : '/';
      $slot['target'] = (isset($a['hambTarget']) && $a['hambTarget'] === 'blank') ? 'blank' : 'standard';
    }
    $actions[1] = dkip_hdr_normalize_action($slot, $defaults[1]);
  }

  return $actions;
}

function dkip_hdr_prepare_actions($rawAttrs, &$a){
  $defaults = dkip_hdr_actions_defaults();
  $hasExplicit = array_key_exists('actions', $rawAttrs);
  $actions = [];

  if ($hasExplicit) {
    $input = isset($a['actions']) && is_array($a['actions']) ? $a['actions'] : [];
    $max = count($defaults);
    for ($i = 0; $i < $max; $i++) {
      $actions[$i] = dkip_hdr_normalize_action($input[$i] ?? [], $defaults[$i]);
    }
  } else {
    $actions = dkip_hdr_migrate_legacy_actions($a, $defaults);
  }

  return $actions;
}

function dkip_hdr_render_modal($args){
  $id = $args['id'];
  $title = $args['title'];
  $body = $args['body'];
  $close = $args['close'];
  $classes = isset($args['classes']) ? (array)$args['classes'] : [];
  $data = isset($args['data']) && is_array($args['data']) ? $args['data'] : [];
  $extraStyle = isset($args['style']) ? trim($args['style']) : '';

  $classAttr = ['dkip-modal'];
  foreach ($classes as $class) {
    $classAttr[] = sanitize_html_class($class);
  }
  $classAttr = implode(' ', array_filter($classAttr));

  $dataAttr = '';
  foreach ($data as $attr => $value) {
    $dataAttr .= ' '.esc_attr($attr).'="'.esc_attr($value).'"';
  }

  $styleAttr = $extraStyle !== '' ? ' style="'.$extraStyle.'"' : '';
  $labelId = $id.'-title';

  return '<div class="'.esc_attr($classAttr).'" id="'.esc_attr($id).'" hidden'.$dataAttr.$styleAttr.' aria-hidden="true">
    <div class="dkip-modal__backdrop" data-dkip-backdrop></div>
    <div class="dkip-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="'.esc_attr($labelId).'" tabindex="-1">
      <div class="dkip-modal__head">
        <span class="dkip-modal__title" id="'.esc_attr($labelId).'">'.esc_html($title).'</span>
        <button type="button" class="dkip-modal__close" aria-label="'.esc_attr($close).'" data-dkip-close>'.dkip_hdr_svg('close', 18).'</button>
      </div>
      <div class="dkip-modal__body">'.$body.'</div>
      <div class="dkip-modal__foot"><button type="button" class="dkip-modal__hint" data-dkip-close>'.esc_html($close).'</button></div>
    </div>
  </div>';
}

function dkip_hdr_render_mega_body($items, $columns, $label){
  $columns = max(1, min(4, intval($columns)));
  if (empty($items)) {
    return '<div class="dkip-mega__empty">'.esc_html__('Keine Eintraege definiert','dkip').'</div>';
  }
  $links = '';
  foreach ($items as $item) {
    $url = !empty($item['url']) ? esc_url($item['url']) : '#';
    $target = ($item['target'] === 'blank') ? ' target="_blank" rel="noopener"' : '';
    $links .= '<a class="dkip-mega__item" href="'.$url.'"'.$target.'>'.esc_html($item['label']).'</a>';
  }
  $aria = $label !== '' ? $label : __('Menue','dkip');
  return '<nav class="dkip-mega__nav" aria-label="'.esc_attr($aria).'"><div class="dkip-mega__grid" style="--dkip-mega-cols:'.$columns.';">'.$links.'</div></nav>';
}

function dkip_hdr_render($attrs, $content = '', $block = null){
  $rawAttrs = $attrs;
  $defaults = [
    'widthPx'=>360,'fullWidth'=>true,'rootPadX'=>0,'rootPadY'=>0,'centered'=>true,'height'=>56,'gap'=>8,'innerPadX'=>10,'innerPadY'=>0,
    'bgColor'=>'#0b1220','textColor'=>'#e5e7eb','iconColor'=>'#e5e7eb','ctrBorderColor'=>'#1f2937','ctrBorderWidth'=>1,
    'ctrRadius'=>12,'ctrRadiusTL'=>12,'ctrRadiusTR'=>12,'ctrRadiusBR'=>12,'ctrRadiusBL'=>12,'ctrShadow'=>'0 6px 18px rgba(0,0,0,.35)',
    'btnBg'=>'transparent','btnColor'=>'#e5e7eb','btnBorder'=>'transparent','btnHoverBg'=>'rgba(255,255,255,.06)','btnRadius'=>10,
    'iconSize'=>20,'icoStroke'=>1.8,'icoOpacity'=>90,'icoHover'=>'',
    'actions'=>dkip_hdr_actions_defaults(),'megaItems'=>[],'megaColumns'=>2,'megaPosition'=>'right','megaWidth'=>'min(960px, 95vw)','megaHeight'=>'min(680px, 90vh)','megaMinWidth'=>'320px','megaMaxWidth'=>'95vw','megaMinHeight'=>'240px','megaMaxHeight'=>'90vh',
    'showHome'=>true,'showBack'=>true,'showForward'=>true,'showHamburger'=>true,'order'=>['home','back','forward','hamburger'],
    'homeMode'=>'link','homeUrl'=>'/','homeTarget'=>'standard',
    'hambUseInternal'=>true,'hambLabel'=>'Menue','hambUrl'=>'/','hambTarget'=>'standard',
    'menuItems'=>[
      ['label'=>'Start','url'=>'/','target'=>'standard'],
      ['label'=>'Kontakt','url'=>'/kontakt','target'=>'standard']
    ],
    'hbBg'=>'','hbColor'=>'','hbIconBg'=>'','hbBorder'=>'','hbBw'=>0,'hbRadius'=>10,'hbPad'=>8,
    'infoEnabled'=>true,'infoMode'=>'modal','infoLabel'=>'Info','infoTarget'=>'standard','infoUrl'=>'/','infoContentType'=>'rich','infoRich'=>'<p>Inhalt...</p>','infoHTML'=>'<p>Inhalt...</p>','infoClose'=>'Schliessen','infoTitle'=>'Info',
    'logoEnabled'=>true,'logoID'=>0,'logoURL'=>'','logoAlt'=>'','logoHeight'=>28,'logoForm'=>'auto','logoRadius'=>8,'logoBg'=>'transparent','logoPad'=>2,'logoMode'=>'modal','logoHref'=>'/','logoTarget'=>'standard','logoTitle'=>'Logo','logoContentType'=>'rich','logoRich'=>'<p>Logo-Content</p>','logoHTML'=>'<p>Logo-Content</p>','logoClose'=>'Schliessen','logoMime'=>'',
    'companyEnabled'=>false,'companyLabel'=>'','companyMode'=>'text','companyUrl'=>'/','companyTarget'=>'standard','companyTitle'=>'Ueber uns','companyContentType'=>'rich','companyRich'=>'<p>Unternehmensinfo</p>','companyHTML'=>'<p>Unternehmensinfo</p>','companyClose'=>'Schliessen',
    'logoWideID'=>0,'logoWideURL'=>'','logoWideAlt'=>'','logoVariant'=>'square',
    'modalBg'=>'#0f172a','modalBackdrop'=>'rgba(0,0,0,.40)','modalCloseColor'=>'#ffffff','modalW'=>420,'modalH'=>360,'modalPos'=>'bl','modalV'=>'bottom','modalIcon'=>'ghost','modalHeadBg'=>'#0f172a','modalBorder'=>'rgba(255,255,255,.20)','modalTitleColor'=>'#ffffff','modalRadius'=>12,'modalIconBg'=>'transparent','modalIconColor'=>'#ffffff'
  ];

  $a = wp_parse_args($attrs, $defaults);

  foreach (['TL','TR','BR','BL'] as $corner) {
    $key = 'ctrRadius'.$corner;
    if (!isset($a[$key]) || $a[$key] === '') { $a[$key] = $a['ctrRadius']; }
  }

  $a['megaItems'] = dkip_hdr_prepare_mega_items($a['megaItems']);
  if (!array_key_exists('megaItems', $rawAttrs) && dkip_bool($a['hambUseInternal'])) {
    $fromLegacy = dkip_hdr_prepare_mega_items($a['menuItems']);
    if (!empty($fromLegacy)) {
      $a['megaItems'] = $fromLegacy;
    }
  }

  $actions = dkip_hdr_prepare_actions($rawAttrs, $a);
  $a['actions'] = $actions;

  $logoSize = max(12, intval($a['logoHeight']));
  $logoRadius = ($a['logoForm'] === 'round') ? $logoSize : (($a['logoForm'] === 'square') ? 0 : intval($a['logoRadius']));
  $icoOpacity = max(50, min(100, intval($a['icoOpacity']))) / 100;

  $icon_r = 0;
  if ($a['modalIcon'] === 'circle') { $icon_r = 9999; }
  elseif ($a['modalIcon'] === 'square') { $icon_r = 4; }
  elseif ($a['modalIcon'] === 'rounded') { $icon_r = 10; }

  $widthVar = dkip_bool($a['fullWidth']) ? '100%' : (intval($a['widthPx']).'px');

  $megaWidth    = dkip_hdr_sanitize_dimension($a['megaWidth'], 'min(960px, 95vw)');
  $megaHeight   = dkip_hdr_sanitize_dimension($a['megaHeight'], 'min(680px, 90vh)');
  $megaMinWidth = dkip_hdr_sanitize_dimension($a['megaMinWidth'], '320px');
  $megaMaxWidth = dkip_hdr_sanitize_dimension($a['megaMaxWidth'], '95vw');
  $megaMinHeight= dkip_hdr_sanitize_dimension($a['megaMinHeight'], '240px');
  $megaMaxHeight= dkip_hdr_sanitize_dimension($a['megaMaxHeight'], '90vh');
  $megaPos = in_array($a['megaPosition'], ['left','right','center'], true) ? $a['megaPosition'] : 'right';

  $modalV = in_array($a['modalV'], ['top','bottom','center'], true) ? $a['modalV'] : 'bottom';

  $style = sprintf(
    '--dkip-bg:%1$s;--dkip-color:%2$s;--dkip-icon:%3$s;--dkip-ctr-bc:%4$s;--dkip-ctr-bw:%5$dpx;' .
    '--dkip-ctr-rtl:%6$dpx;--dkip-ctr-rtr:%7$dpx;--dkip-ctr-rbr:%8$dpx;--dkip-ctr-rbl:%9$dpx;--dkip-ctr-shadow:%10$s;' .
    '--dkip-h:%11$dpx;--dkip-gap:%12$dpx;--dkip-pad-x:%13$dpx;--dkip-pad-y:%14$dpx;' .
    '--dkip-root-px:%15$dpx;--dkip-root-py:%16$dpx;--dkip-width:%17$s;' .
    '--dkip-btn-bg:%18$s;--dkip-btn-color:%19$s;--dkip-btn-border:%20$s;--dkip-btn-hover:%21$s;--dkip-btn-r:%22$dpx;' .
    '--dkip-logo-bg:%23$s;--dkip-logo-r:%24$dpx;--dkip-logo-pad:%25$dpx;' .
    '--dkip-modal-bg:%26$s;--dkip-modal-backdrop:%27$s;--dkip-modal-close:%28$s;--dkip-modal-w:%29$dpx;--dkip-modal-h:%30$dpx;--dkip-modal-head-bg:%31$s;--dkip-modal-border:%32$s;--dkip-modal-title:%33$s;--dkip-modal-r:%34$dpx;' .
    '--dkip-modal-ico-bg:%35$s;--dkip-modal-ico-color:%36$s;--dkip-modal-ico-r:%37$dpx;' .
    '--dkip-ico-stroke:%38$s;--dkip-ico-opacity:%39$s;--dkip-ico-hover:%40$s;',
    esc_attr($a['bgColor']), esc_attr($a['textColor']), esc_attr($a['iconColor']), esc_attr($a['ctrBorderColor']), intval($a['ctrBorderWidth']),
    intval($a['ctrRadiusTL']), intval($a['ctrRadiusTR']), intval($a['ctrRadiusBR']), intval($a['ctrRadiusBL']), esc_attr($a['ctrShadow']),
    intval($a['height']), intval($a['gap']), intval($a['innerPadX']), intval($a['innerPadY']),
    intval($a['rootPadX']), intval($a['rootPadY']), esc_attr($widthVar),
    esc_attr($a['btnBg']), esc_attr($a['btnColor']), esc_attr($a['btnBorder']), esc_attr($a['btnHoverBg']), intval($a['btnRadius']),
    esc_attr($a['logoBg']), $logoRadius, intval($a['logoPad']),
    esc_attr($a['modalBg']), esc_attr($a['modalBackdrop']), esc_attr($a['modalCloseColor']), intval($a['modalW']), intval($a['modalH']), esc_attr($a['modalHeadBg']), esc_attr($a['modalBorder']), esc_attr($a['modalTitleColor']), intval($a['modalRadius']),
    esc_attr($a['modalIconBg']), esc_attr($a['modalIconColor']), intval($icon_r),
    esc_attr($a['icoStroke']).'px', esc_attr($icoOpacity), $a['icoHover'] ? esc_attr($a['icoHover']) : 'currentColor'
  );

  $style .= '--dkip-mega-width:'.esc_attr($megaWidth).';--dkip-mega-height:'.esc_attr($megaHeight).';--dkip-mega-min-width:'.esc_attr($megaMinWidth).';--dkip-mega-max-width:'.esc_attr($megaMaxWidth).';--dkip-mega-min-height:'.esc_attr($megaMinHeight).';--dkip-mega-max-height:'.esc_attr($megaMaxHeight).';';

  $instance = wp_unique_id('dkip-hdr-');
  $modals = [];

  $logoEl = '';
  if (dkip_bool($a['logoEnabled'])) {
    $useWide = ($a['logoVariant'] === 'wide') || ($a['logoVariant'] === 'auto' && !empty($a['logoWideURL']));
    $logoMime = !empty($a['logoMime']) ? $a['logoMime'] : '';
    $logoUrl = $useWide ? $a['logoWideURL'] : $a['logoURL'];

    if (!$logoMime && $a['logoID']) {
      $logoMime = get_post_mime_type($a['logoID']);
    }
    if (!$logoMime && $logoUrl && preg_match('/\.gif($|\?)/i', $logoUrl)) {
      $logoMime = 'image/gif';
    }
    $logoIsGif = $logoMime && stripos($logoMime, 'gif') !== false;

    if ($a['logoID']) {
      if ($logoIsGif) {
        $src = wp_get_attachment_image_url($a['logoID'], 'full');
        if ($src) { $logoUrl = $src; }
      } elseif (!$logoUrl) {
        $src = wp_get_attachment_image_url($a['logoID'], 'full');
        if ($src) { $logoUrl = $src; }
      }
    }

    if ($useWide && $logoUrl) {
      $imgAttrs = 'class="dkip-logo__img dkip-logo__img--wide" src="'.esc_url($logoUrl).'" alt="'.esc_attr($a['logoWideAlt']).'" height="'.$logoSize.'"';
    } else {
      $imgAttrs = 'class="dkip-logo__img" src="'.esc_url($logoUrl).'" alt="'.esc_attr($a['logoAlt']).'" width="'.$logoSize.'" height="'.$logoSize.'"';
    }
    if ($logoIsGif) {
      $imgAttrs .= ' fetchpriority="high" decoding="async"';
    } else {
      $imgAttrs .= ' loading="lazy" decoding="async"';
    }
    $img = $logoUrl ? '<img '.$imgAttrs.' />' : '<span class="dkip-logo__ph" style="width:'.$logoSize.'px;height:'.$logoSize.'px;line-height:'.$logoSize.'px">L</span>';
    $btn = '<span class="dkip-logo'.($useWide ? ' dkip-logo--wide' : '').'">'.$img.'</span>';

    if ($a['logoMode'] === 'link' && !empty($a['logoHref'])) {
      $target = $a['logoTarget'] === 'blank' ? ' target="_blank" rel="noopener"' : '';
      $logoEl = '<a href="'.esc_url($a['logoHref']).'" class="dkip-logo__wrap"'.$target.' aria-label="'.esc_attr($a['logoTitle']).'">'.$btn.'</a>';
    } elseif ($a['logoMode'] === 'modal') {
      $logoModalId = $instance.'-logo';
      $body = ($a['logoContentType'] === 'html') ? $a['logoHTML'] : $a['logoRich'];
      $modals[] = dkip_hdr_render_modal([
        'id' => $logoModalId,
        'title' => $a['logoTitle'],
        'body' => wp_kses_post($body),
        'close' => $a['logoClose'],
        'classes' => ['is-logo']
      ]);
      $logoEl = '<button type="button" class="dkip-logo__wrap" data-dkip-action="modal" data-dkip-target="#'.esc_attr($logoModalId).'" aria-haspopup="dialog" aria-expanded="false" aria-label="'.esc_attr($a['logoTitle']).'">'.$btn.'</button>';
    } else {
      $logoEl = '<span class="dkip-logo__wrap" aria-label="'.esc_attr($a['logoTitle']).'">'.$btn.'</span>';
    }
  }

  $companyEl = '';
  if (dkip_bool($a['companyEnabled']) && trim($a['companyLabel']) !== '') {
    $companyLabel = esc_html($a['companyLabel']);
    $companyLabelAttr = esc_attr($a['companyLabel']);
    $companyMode  = in_array($a['companyMode'], ['text','link','modal'], true) ? $a['companyMode'] : 'text';
    if ($companyMode === 'link') {
      $href  = !empty($a['companyUrl']) ? esc_url($a['companyUrl']) : '#';
      $target = ($a['companyTarget'] === 'blank') ? ' target="_blank" rel="noopener"' : '';
      $companyEl = '<a class="dkip-company dkip-company--link dkip-btn dkip-btn--label" href="'.$href.'"'.$target.' aria-label="'.$companyLabelAttr.'">'.$companyLabel.'</a>';
    } elseif ($companyMode === 'modal') {
      $companyModalId = $instance.'-company';
      $companyBody = ($a['companyContentType'] === 'html') ? $a['companyHTML'] : $a['companyRich'];
      $modals[] = dkip_hdr_render_modal([
        'id' => $companyModalId,
        'title' => $a['companyTitle'],
        'body' => wp_kses_post($companyBody),
        'close' => $a['companyClose'],
        'classes' => ['is-company']
      ]);
      $companyEl = '<button type="button" class="dkip-company dkip-company--modal dkip-btn dkip-btn--label" data-dkip-action="modal" data-dkip-target="#'.esc_attr($companyModalId).'" aria-haspopup="dialog" aria-expanded="false" aria-label="'.$companyLabelAttr.'">'.$companyLabel.'</button>';
    } else {
      $companyEl = '<span class="dkip-company dkip-company--text dkip-btn dkip-btn--label">'.$companyLabel.'</span>';
    }
  }



  $buttons = [];
  foreach ($actions as $idx => $slot) {
    if (!is_array($slot) || ($slot['mode'] ?? 'off') === 'off') { continue; }
    $label = $slot['label'] !== '' ? $slot['label'] : (($slot['mode'] === 'mega') ? __('Menue','dkip') : sprintf(__('Action %d','dkip'), $idx + 1));
    $iconHtml = $slot['icon'] !== 'none' ? dkip_hdr_svg($slot['icon'], intval($a['iconSize'])) : '';
    $labelHtml = $slot['label'] !== '' ? '<span class="dkip-btn__label">'.esc_html($slot['label']).'</span>' : '';
    $inner = $iconHtml.$labelHtml;
    if ($inner === '') {
      $inner = '<span class="dkip-btn__label">'.esc_html($label).'</span>';
    }
    $slotAttr = esc_attr((string)$idx);
    $ariaLabel = esc_attr($label);

    if ($slot['mode'] === 'link') {
      $href = !empty($slot['url']) ? esc_url($slot['url']) : '#';
      $target = ($slot['target'] === 'blank') ? ' target="_blank" rel="noopener"' : '';
      $buttons[] = '<a class="dkip-btn dkip-action" data-dkip-slot="'.$slotAttr.'" data-dkip-action="link" href="'.$href.'"'.$target.' aria-label="'.$ariaLabel.'">'.$inner.'</a>';
    } elseif ($slot['mode'] === 'modal') {
      $modalId = $instance.'-act-'.$idx;
      $body = wp_kses_post($slot['content']);
      $modals[] = dkip_hdr_render_modal([
        'id' => $modalId,
        'title' => $slot['title'],
        'body' => $body,
        'close' => $slot['closeLabel'],
        'classes' => ['is-action']
      ]);
      $buttons[] = '<button type="button" class="dkip-btn dkip-action" data-dkip-slot="'.$slotAttr.'" data-dkip-action="modal" data-dkip-target="#'.esc_attr($modalId).'" aria-haspopup="dialog" aria-expanded="false" aria-label="'.$ariaLabel.'">'.$inner.'</button>';
    } elseif ($slot['mode'] === 'mega') {
      $modalId = $instance.'-mega-'.$idx;
      $body = dkip_hdr_render_mega_body($a['megaItems'], $a['megaColumns'], $slot['label']);
      $modals[] = dkip_hdr_render_modal([
        'id' => $modalId,
        'title' => $slot['label'] !== '' ? $slot['label'] : __('Menue','dkip'),
        'body' => $body,
        'close' => __('Schliessen','dkip'),
        'classes' => ['is-mega'],
        'data' => ['data-dkip-modal-type'=>'mega']
      ]);
      $buttons[] = '<button type="button" class="dkip-btn dkip-action" data-dkip-slot="'.$slotAttr.'" data-dkip-action="mega" data-dkip-target="#'.esc_attr($modalId).'" aria-haspopup="dialog" aria-expanded="false" aria-label="'.$ariaLabel.'">'.$inner.'</button>';
    }
  }

  $html  = '<div id="'.esc_attr($instance).'" class="dkip-hdr'.(dkip_bool($a['centered']) ? ' is-centered' : '').'" style="'.$style.'" data-centered="'.(dkip_bool($a['centered']) ? '1' : '0').'" data-width="'.intval($a['widthPx']).'" data-mpos="'.esc_attr($a['modalPos']).'" data-mv="'.esc_attr($modalV).'" data-mega-pos="'.esc_attr($megaPos).'">';
  $html .= '  <div class="dkip-hdr__inner" style="width:var(--dkip-width);max-width:100%">';
  $html .= '    <div class="dkip-hdr__cluster dkip-hdr__cluster--left">'.$logoEl.$companyEl.'</div>';
  $html .= '    <div class="dkip-hdr__spacer"></div>';
  $html .= '    <nav class="dkip-hdr__cluster dkip-hdr__cluster--right" aria-label="'.esc_attr__('Aktionen','dkip').'">'.implode('', $buttons).'</nav>';
  $html .= '  </div>';
  $html .= implode('', $modals);
  $html .= '<!-- dkip-header -->';
  $html .= '</div>';

  return $html;
}
