(function(wp){
  const { __ } = wp.i18n;
  const { registerBlockType } = wp.blocks;
  const {
    PanelBody, TextControl, ToggleControl, RangeControl, SelectControl,
    Button, TextareaControl, ColorPicker, ColorPalette, Popover, Notice
  } = wp.components;
  const { InspectorControls, useBlockProps, MediaUpload, MediaUploadCheck, RichText } = wp.blockEditor;
  const { useState } = wp.element;

  function toInt(v, d){ v=parseInt(v,10); return isNaN(v)? d : v; }

  function ColorField(props){
    const { label, value, onChange, presets=[] } = props;
    const [show, setShow] = useState(false);
    const presetColors = presets.length ? presets : [
      {name:'Schwarz',color:'#000000'},{name:'WeiÃ',color:'#FFFFFF'},
      {name:'Nacht',color:'#0f172a'},{name:'Slate',color:'#1f2937'},
      {name:'Grau-300',color:'#d1d5db'},{name:'Hover Hell',color:'rgba(255,255,255,.06)'}
    ];
    return wp.element.createElement('div', { className:'dkip-colorfield' },
      wp.element.createElement('div', { style:{display:'flex',gap:'8px',alignItems:'center',marginBottom:'6px'} },
        wp.element.createElement('div', { style:{flex:'1'} },
          wp.element.createElement(TextControl, { label, value: value||'', onChange })
        ),
        wp.element.createElement(Button, { onClick:()=>setShow(s=>!s) }, __('Picker','dkip'))
      ),
      wp.element.createElement(ColorPalette, { colors:presetColors, value:value, onChange }),
      show && wp.element.createElement(Popover, { onClose:()=>setShow(false) },
        wp.element.createElement('div', { style:{padding:'8px'} },
          wp.element.createElement(ColorPicker, { color:value, onChangeComplete:(v)=>onChange(v.hex||v) })
        )
      )
    );
  }

  function MenuEditor({ items, onChange }){
    let arr = Array.isArray(items) ? items.slice() : [];

    function commit(next){
      arr = Array.isArray(next) ? next.slice() : [];
      if (typeof onChange === 'function'){
        onChange(next);
      }
    }

    function update(index, patch){
      const next = arr.slice();
      next[index] = Object.assign({}, next[index] || {}, patch);
      commit(next);
    }

    function add(){
      commit(arr.concat([{ label:'', url:'/', target:'standard' }]));
    }

    function remove(index){
      const next = arr.slice();
      next.splice(index, 1);
      commit(next);
    }

    function move(index, offset){
      const target = index + offset;
      if (target < 0 || target >= arr.length){ return; }
      const next = arr.slice();
      const item = next.splice(index, 1)[0];
      next.splice(target, 0, item);
      commit(next);
    }

    return wp.element.createElement('div', null,
      arr.map(function(item, index){
        return wp.element.createElement('div', { key:index, className:'dkip-menuitem' },
          wp.element.createElement('div', { style:{ display:'flex', gap:'8px' } },
            wp.element.createElement(TextControl, { label:__('Label','dkip'), value:item && item.label || '', onChange:function(value){ update(index, { label:value }); } }),
            wp.element.createElement(TextControl, { label:'URL', value:item && item.url || '/', onChange:function(value){ update(index, { url:value }); } })
          ),
          wp.element.createElement('div', { style:{ display:'flex', gap:'8px', alignItems:'center' } },
            wp.element.createElement(SelectControl, { label:'Target', value:item && item.target || 'standard', options:[{ label:'Standard', value:'standard' }, { label:'Neuer Tab', value:'blank' }], onChange:function(value){ update(index, { target:value }); } }),
            wp.element.createElement(Button, { onClick:function(){ move(index, -1); }, variant:'secondary', disabled:index===0 }, __('Up','dkip')),
            wp.element.createElement(Button, { onClick:function(){ move(index, 1); }, variant:'secondary', disabled:index===arr.length-1 }, __('Down','dkip')),
            wp.element.createElement(Button, { onClick:function(){ remove(index); }, variant:'destructive' }, __('Entfernen','dkip'))
          ),
          wp.element.createElement('hr', null)
        );
      }),
      wp.element.createElement(Button, { onClick:add, variant:'primary' }, __('Eintrag hinzufuegen','dkip'))
    );
  }


  const ACTION_DEFAULTS = [
    { mode:'link', icon:'home', label:'Home', url:'/', target:'standard' },
    { mode:'modal', icon:'info', label:'Info', contentType:'rich', content:'<p>Inhalt...</p>', title:'Info', closeLabel:'Schliessen' },
    { mode:'off', icon:'grid', label:'Mehr', url:'', target:'standard' }
  ];

  const ACTION_ICONS = [
    { label: __('Kein Icon','dkip'), value:'none' },
    { label: 'Home', value:'home' },
    { label: 'Info', value:'info' },
    { label: 'Grid', value:'grid' },
    { label: 'Link', value:'link' },
    { label: 'External', value:'external' },
    { label: 'Star', value:'star' },
    { label: 'User', value:'user' },
    { label: 'Mail', value:'mail' },
    { label: 'Calendar', value:'calendar' },
    { label: 'Chat', value:'chat' },
    { label: 'Bell', value:'bell' },
    { label: 'Bookmark', value:'bookmark' },
    { label: 'Phone', value:'phone' }
  ];

  function normalizeActions(list){
    const base = ACTION_DEFAULTS.map(function(item){ return Object.assign({}, item); });
    if (!Array.isArray(list)){ return base; }
    return base.map(function(def, index){ return Object.assign({}, def, list[index] || {}); });
  }



  registerBlockType('dkip/header', {
    apiVersion: 2,
    title: __('dKip Header','dkip'),
    icon: 'menu',
    category: 'widgets',
    supports: { html:false, align:false },
    edit: function(props){
      const a = props.attributes;
      const setA = (next)=>props.setAttributes(next);
      const bp = useBlockProps({ className:'dkip-hdr__editor-wrap' });

      const actions = normalizeActions(a.actions);
      function setAction(index, patch){
        const next = normalizeActions(a.actions).map((item, i)=> i===index ? Object.assign({}, item, patch) : Object.assign({}, item));
        setA({ actions: next });
      }

      const iconR = (a.modalIcon==='circle')? '9999px' : (a.modalIcon==='square')? '4px' : (a.modalIcon==='rounded')? '10px' : '0px';
      const styleVars = {
        '--dkip-bg': a.bgColor, '--dkip-color': a.textColor, '--dkip-icon': a.iconColor,
        '--dkip-ctr-bc': a.ctrBorderColor, '--dkip-ctr-bw': (a.ctrBorderWidth||1)+'px',
        '--dkip-ctr-rtl': (a.ctrRadiusTL||12)+'px', '--dkip-ctr-rtr': (a.ctrRadiusTR||12)+'px', '--dkip-ctr-rbr': (a.ctrRadiusBR||12)+'px', '--dkip-ctr-rbl': (a.ctrRadiusBL||12)+'px',
        '--dkip-ctr-shadow': a.ctrShadow,

        '--dkip-h': (a.height||56)+'px', '--dkip-gap': (a.gap||8)+'px',
        '--dkip-pad-x': (a.innerPadX||10)+'px', '--dkip-pad-y': (a.innerPadY||0)+'px',

        '--dkip-root-px': (a.rootPadX||0)+'px', '--dkip-root-py': (a.rootPadY||0)+'px',
        '--dkip-width': (a.fullWidth ? '100%' : (a.widthPx||360)+'px'),

        '--dkip-btn-bg': a.btnBg, '--dkip-btn-color': a.btnColor, '--dkip-btn-border': a.btnBorder, '--dkip-btn-hover': a.btnHoverBg, '--dkip-btn-r': (a.btnRadius||10)+'px',

        '--dkip-hb-bg': a.hbBg||'var(--dkip-btn-bg)', '--dkip-hb-color': a.hbColor||'var(--dkip-btn-color)',
        '--dkip-hb-ico-bg': a.hbIconBg||'transparent', '--dkip-hb-bc': a.hbBorder||'var(--dkip-btn-border)',
        '--dkip-hb-bw': (a.hbBw||0)+'px', '--dkip-hb-r': (a.hbRadius||10)+'px', '--dkip-hb-pad': (a.hbPad||8)+'px',

        '--dkip-logo-bg': a.logoBg, '--dkip-logo-r': (a.logoForm==='round' ? (a.logoHeight||28)+'px' : (a.logoForm==='square'? '0px' : (a.logoRadius||8)+'px')), '--dkip-logo-pad': (a.logoPad||2)+'px',

        '--dkip-modal-bg': a.modalBg, '--dkip-modal-backdrop': a.modalBackdrop, '--dkip-modal-close': a.modalCloseColor,
        '--dkip-modal-w': (a.modalW||420)+'px', '--dkip-modal-h': (a.modalH||360)+'px',
        '--dkip-modal-head-bg': a.modalHeadBg, '--dkip-modal-border': a.modalBorder,
        '--dkip-modal-title': a.modalTitleColor, '--dkip-modal-r': (a.modalRadius||12)+'px',
        '--dkip-modal-ico-bg': a.modalIconBg, '--dkip-modal-ico-color': a.modalIconColor, '--dkip-modal-ico-r': iconR,
        '--dkip-mega-width': a.megaWidth||'min(960px, 95vw)', '--dkip-mega-height': a.megaHeight||'min(680px, 90vh)',
        '--dkip-mega-min-width': a.megaMinWidth||'320px', '--dkip-mega-max-width': a.megaMaxWidth||'95vw',
        '--dkip-mega-min-height': a.megaMinHeight||'240px', '--dkip-mega-max-height': a.megaMaxHeight||'90vh',

        '--dkip-ico-stroke': (a.icoStroke||1.8)+'px',
        '--dkip-ico-opacity': (typeof a.icoOpacity==='number'? a.icoOpacity : 90)/100,
        '--dkip-ico-hover': a.icoHover || 'currentColor'
      };

      // Querlogo-Validierung (nur Hinweis)
      const [wideWarn, setWideWarn] = useState('');
      function onSelectWide(m){
        const url = (m.sizes && m.sizes.medium && m.sizes.medium.url) || m.url || m.source_url || '';
        setA({logoWideID:m.id, logoWideURL:url, logoWideAlt:m.alt||''});
        try{
          const w = (m.media_details && m.media_details.width) || 0;
          const h = (m.media_details && m.media_details.height) || 0;
          if(w && h && (w/h) < 1.5){ setWideWarn(__('Hinweis: Querlogo ist relativ hoch (SeitenverhÃ¤ltnis < 1.5).','dkip')); }
          else setWideWarn('');
        }catch(e){ setWideWarn(''); }
      }

      function LogoPreview(){
        const size = a.logoHeight||28;
        if(a.logoVariant==='wide' && a.logoWideURL){
          return wp.element.createElement('img',{className:'dkip-logo__img dkip-logo__img--wide',src:a.logoWideURL,alt:a.logoWideAlt||'',height:size});
        }
        if(a.logoURL){
          return wp.element.createElement('img',{className:'dkip-logo__img',src:a.logoURL,alt:a.logoAlt||'',width:size,height:size});
        }
        return wp.element.createElement('span',{className:'dkip-logo__ph',style:{width:size+'px',height:size+'px',lineHeight:size+'px'}},'L');
      }

      function CompanyPreview(){
        if(!a.companyEnabled || !(a.companyLabel||'').trim()){ return null; }
        return wp.element.createElement('span',{className:'dkip-company dkip-btn dkip-btn--label'}, a.companyLabel || 'Firma');
      }

      return wp.element.createElement('div', bp,
        wp.element.createElement(InspectorControls,null,
          // Modal â Layout & Theme
          wp.element.createElement(PanelBody,{title:__('Modal â Layout & Theme','dkip'),initialOpen:true},
            wp.element.createElement(RangeControl,{label:__('Breite (px)','dkip'),min:240,max:840,value:toInt(a.modalW,420),onChange:v=>setA({modalW:toInt(v,420)})}),
            wp.element.createElement(RangeControl,{label:__('HÃ¶he (px)','dkip'),min:160,max:720,value:toInt(a.modalH,360),onChange:v=>setA({modalH:toInt(v,360)})}),
            wp.element.createElement(SelectControl,{label:__('Vertikale Position','dkip'),value:a.modalV||'bottom',
              options:[{label:'Oben (zentriert)',value:'top'},{label:'Zentriert',value:'center'},{label:'Unten (zentriert)',value:'bottom'}],
              onChange:v=>setA({modalV:v})
            }),
            wp.element.createElement(SelectControl,{label:__('Close-Icon-Stil','dkip'),value:a.modalIcon||'ghost',
              options:[{label:'Ghost',value:'ghost'},{label:'Circle',value:'circle'},{label:'Square',value:'square'},{label:'Rounded',value:'rounded'}],
              onChange:v=>setA({modalIcon:v})
            }),
            wp.element.createElement(ColorField,{label:__('Dialog-Hintergrund','dkip'),value:a.modalBg,onChange:v=>setA({modalBg:v})}),
            wp.element.createElement(ColorField,{label:__('Backdrop','dkip'),value:a.modalBackdrop,onChange:v=>setA({modalBackdrop:v})}),
            wp.element.createElement(ColorField,{label:__('Header-Hintergrund','dkip'),value:a.modalHeadBg,onChange:v=>setA({modalHeadBg:v})}),
            wp.element.createElement(ColorField,{label:__('Border-Farbe','dkip'),value:a.modalBorder,onChange:v=>setA({modalBorder:v})}),
            wp.element.createElement(ColorField,{label:__('Titel-Farbe','dkip'),value:a.modalTitleColor,onChange:v=>setA({modalTitleColor:v})}),
            wp.element.createElement(RangeControl,{label:__('Radius (Modal, px)','dkip'),min:0,max:24,value:toInt(a.modalRadius,12),onChange:v=>setA({modalRadius:toInt(v,12)})}),
            wp.element.createElement(ColorField,{label:__('Close-Icon BG','dkip'),value:a.modalIconBg,onChange:v=>setA({modalIconBg:v})}),
            wp.element.createElement(ColorField,{label:__('Close-Icon Farbe','dkip'),value:a.modalIconColor,onChange:v=>setA({modalIconColor:v})})
          ),

          // Icons â App-like
          wp.element.createElement(PanelBody,{title:__('Icons â App-Stil','dkip'),initialOpen:false},
            wp.element.createElement(RangeControl,{label:__('Icon-GrÃ¶Ãe (px)','dkip'),min:14,max:32,value:toInt(a.iconSize,20),onChange:v=>setA({iconSize:toInt(v,20)})}),
            wp.element.createElement(RangeControl,{label:__('Strich (px)','dkip'),min:1,max:3,step:0.1,value:a.icoStroke||1.8,onChange:v=>setA({icoStroke:parseFloat(v)})}),
            wp.element.createElement(RangeControl,{label:__('OpazitÃ¤t (%)','dkip'),min:50,max:100,value:toInt(a.icoOpacity,90),onChange:v=>setA({icoOpacity:toInt(v,90)})}),
            wp.element.createElement(ColorField,{label:__('Icon-Hover-Farbe (optional)','dkip'),value:a.icoHover,onChange:v=>setA({icoHover:v})})
          ),

          // Container & Buttons (inkl. Edge-to-edge & Ecken)
          wp.element.createElement(PanelBody,{title:__('Aussehen â Container & Buttons','dkip'),initialOpen:false},
            wp.element.createElement(ToggleControl,{label:__('Full-Width (bis zum Rand)','dkip'),checked:!!a.fullWidth,onChange:v=>setA({fullWidth:!!v})}),
            wp.element.createElement(RangeControl,{label:__('AuÃenabstand X (Rand)','dkip'),min:0,max:32,value:toInt(a.rootPadX,0),onChange:v=>setA({rootPadX:toInt(v,0)})}),
            wp.element.createElement(RangeControl,{label:__('AuÃenabstand Y','dkip'),min:0,max:32,value:toInt(a.rootPadY,0),onChange:v=>setA({rootPadY:toInt(v,0)})}),

            wp.element.createElement(ColorField,{label:__('Hintergrund','dkip'),value:a.bgColor,onChange:v=>setA({bgColor:v})}),
            wp.element.createElement(ColorField,{label:__('Text','dkip'),value:a.textColor,onChange:v=>setA({textColor:v})}),
            wp.element.createElement(ColorField,{label:__('Icon-Grundfarbe','dkip'),value:a.iconColor,onChange:v=>setA({iconColor:v})}),
            wp.element.createElement(ColorField,{label:__('Border','dkip'),value:a.ctrBorderColor,onChange:v=>setA({ctrBorderColor:v})}),
            wp.element.createElement(RangeControl,{label:__('Border-Breite','dkip'),min:0,max:8,value:toInt(a.ctrBorderWidth,1),onChange:v=>setA({ctrBorderWidth:toInt(v,1)})}),

            wp.element.createElement(RangeControl,{label:__('Radius TL','dkip'),min:0,max:48,value:toInt(a.ctrRadiusTL,12),onChange:v=>setA({ctrRadiusTL:toInt(v,12)})}),
            wp.element.createElement(RangeControl,{label:__('Radius TR','dkip'),min:0,max:48,value:toInt(a.ctrRadiusTR,12),onChange:v=>setA({ctrRadiusTR:toInt(v,12)})}),
            wp.element.createElement(RangeControl,{label:__('Radius BR','dkip'),min:0,max:48,value:toInt(a.ctrRadiusBR,12),onChange:v=>setA({ctrRadiusBR:toInt(v,12)})}),
            wp.element.createElement(RangeControl,{label:__('Radius BL','dkip'),min:0,max:48,value:toInt(a.ctrRadiusBL,12),onChange:v=>setA({ctrRadiusBL:toInt(v,12)})}),
            wp.element.createElement(TextControl,{label:__('Schatten','dkip'),value:a.ctrShadow,onChange:v=>setA({ctrShadow:v})}),

            wp.element.createElement(ColorField,{label:__('Btn-Hintergrund','dkip'),value:a.btnBg,onChange:v=>setA({btnBg:v})}),
            wp.element.createElement(ColorField,{label:__('Btn-Text','dkip'),value:a.btnColor,onChange:v=>setA({btnColor:v})}),
            wp.element.createElement(ColorField,{label:__('Btn-Border','dkip'),value:a.btnBorder,onChange:v=>setA({btnBorder:v})}),
            wp.element.createElement(ColorField,{label:__('Btn-Hover','dkip'),value:a.btnHoverBg,onChange:v=>setA({btnHoverBg:v})}),
            wp.element.createElement(RangeControl,{label:__('Btn-Radius','dkip'),min:0,max:24,value:toInt(a.btnRadius,10),onChange:v=>setA({btnRadius:toInt(v,10)})})
          ),

          // Logo + Querlogo
          wp.element.createElement(PanelBody,{title:__('Logo (links)','dkip'),initialOpen:false},
            wp.element.createElement(ToggleControl,{label:__('Logo anzeigen','dkip'),checked:!!a.logoEnabled,onChange:v=>setA({logoEnabled:!!v})}),
            wp.element.createElement('div',{style:{display:'flex',gap:'8px',alignItems:'center'}},
              a.logoURL ? wp.element.createElement('img',{src:a.logoURL,width:28,height:28,alt:''}) : wp.element.createElement('span',null,__('Kein Bild','dkip')),
              wp.element.createElement(MediaUploadCheck,null,
                wp.element.createElement(MediaUpload,{
                  onSelect:(m)=>setA({logoID:m.id,logoURL:(m.sizes&&m.sizes.thumbnail&&m.sizes.thumbnail.url)||m.url||m.source_url||'',logoAlt:m.alt||''}),
                  allowedTypes:['image'],value:a.logoID||0,
                  render:({open})=>wp.element.createElement(Button,{onClick:open,variant:'secondary'},a.logoURL?__('Logo Ã¤ndern','dkip'):__('Logo wÃ¤hlen (Standard)','dkip'))
                })
              )
            ),
            wp.element.createElement('div',{style:{display:'flex',gap:'8px',alignItems:'center',marginTop:'6px'}},
              a.logoWideURL ? wp.element.createElement('img',{src:a.logoWideURL,style:{height:'28px'},alt:''}) : wp.element.createElement('span',null,__('Kein Querlogo','dkip')),
              wp.element.createElement(MediaUploadCheck,null,
                wp.element.createElement(MediaUpload,{
                  onSelect:(m)=>{ const url=(m.sizes&&m.sizes.medium&&m.sizes.medium.url)||m.url||m.source_url||''; setA({logoWideID:m.id,logoWideURL:url,logoWideAlt:m.alt||''}); },
                  allowedTypes:['image'],value:a.logoWideID||0,
                  render:({open})=>wp.element.createElement(Button,{onClick:open,variant:'secondary'},a.logoWideURL?__('Querlogo Ã¤ndern','dkip'):__('Querlogo wÃ¤hlen','dkip'))
                })
              )
            ),
            wp.element.createElement(SelectControl,{label:__('Variantenwahl','dkip'),value:a.logoVariant||'square',
              options:[{label:'Standard (Quadrat)','value':'square'},{label:'Querlogo','value':'wide'},{label:'Automatisch','value':'auto'}],
              onChange:v=>setA({logoVariant:v})
            }),

            wp.element.createElement(SelectControl,{label:__('Logo-Form','dkip'),value:a.logoForm||'auto',
              options:[{label:'Auto',value:'auto'},{label:'Rund',value:'round'},{label:'Quadrat',value:'square'}],onChange:v=>setA({logoForm:v})}),
            wp.element.createElement(RangeControl,{label:__('Logo-HÃ¶he (px)','dkip'),min:12,max:96,value:toInt(a.logoHeight,28),onChange:v=>setA({logoHeight:toInt(v,28)})}),
            wp.element.createElement(RangeControl,{label:__('Logo-Radius (Auto)','dkip'),min:0,max:24,value:toInt(a.logoRadius,8),onChange:v=>setA({logoRadius:toInt(v,8)})}),
            wp.element.createElement(RangeControl,{label:__('Logo-Padding','dkip'),min:0,max:12,value:toInt(a.logoPad,2),onChange:v=>setA({logoPad:toInt(v,2)})}),
            wp.element.createElement(ColorField,{label:__('Logo-Hintergrund','dkip'),value:a.logoBg,onChange:v=>setA({logoBg:v})}),
            wp.element.createElement(SelectControl,{label:__('Modus','dkip'),value:a.logoMode||'modal',
              options:[{label:'Modal',value:'modal'},{label:'Link',value:'link'},{label:'Keine',value:'none'}],onChange:v=>setA({logoMode:v})}),
            (a.logoMode==='link') && wp.element.createElement(TextControl,{label:__('Link-URL','dkip'),value:a.logoHref,onChange:v=>setA({logoHref:v})}),
            (a.logoMode==='link') && wp.element.createElement(SelectControl,{label:'Target',value:a.logoTarget||'standard',
              options:[{label:'Standard',value:'standard'},{label:'Neuer Tab',value:'blank'}],onChange:v=>setA({logoTarget:v})}),
            (a.logoMode==='modal') && wp.element.createElement(TextControl,{label:__('Modal-Titel','dkip'),value:a.logoTitle,onChange:v=>setA({logoTitle:v})}),
            (a.logoMode==='modal') && wp.element.createElement(SelectControl,{label:__('Inhalt-Typ','dkip'),value:a.logoContentType||'rich',
              options:[{label:'RichText (Editor)',value:'rich'},{label:'HTML',value:'html'}],onChange:v=>setA({logoContentType:v})}),
            (a.logoMode==='modal' && a.logoContentType==='rich') && wp.element.createElement(RichText,{tagName:'div',placeholder:__('Logo-Modal-Inhalt (RichText)','dkip'),value:a.logoRich,onChange:v=>setA({logoRich:v})}),
            (a.logoMode==='modal' && a.logoContentType==='html') && wp.element.createElement(TextareaControl,{label:__('Logo-Modal-Inhalt (HTML)','dkip'),value:a.logoHTML,onChange:v=>setA({logoHTML:v})}),
            (a.logoMode==='modal') && wp.element.createElement(TextControl,{label:__('SchlieÃen-Label','dkip'),value:a.logoClose,onChange:v=>setA({logoClose:v})})
          ),

          // Firma (links)
          wp.element.createElement(PanelBody,{title:__('Firma','dkip'),initialOpen:false},
            wp.element.createElement(ToggleControl,{label:__('Firma anzeigen','dkip'),checked:!!a.companyEnabled,onChange:v=>setA({companyEnabled:!!v})}),
            !!a.companyEnabled && wp.element.createElement(TextControl,{label:__('Label','dkip'),value:a.companyLabel||'',onChange:v=>setA({companyLabel:v})}),
            !!a.companyEnabled && wp.element.createElement(SelectControl,{label:__('Modus','dkip'),value:a.companyMode||'text',options:[{label:__('Nur Text','dkip'),value:'text'},{label:__('Link','dkip'),value:'link'},{label:__('Modal','dkip'),value:'modal'}],onChange:v=>setA({companyMode:v})}),
            (!!a.companyEnabled && a.companyMode==='link') && wp.element.createElement(TextControl,{label:'URL',value:a.companyUrl||'',onChange:v=>setA({companyUrl:v})}),
            (!!a.companyEnabled && a.companyMode==='link') && wp.element.createElement(SelectControl,{label:'Target',value:a.companyTarget||'standard',options:[{label:'Standard',value:'standard'},{label:'Neuer Tab',value:'blank'}],onChange:v=>setA({companyTarget:v})}),
            (!!a.companyEnabled && a.companyMode==='modal') && wp.element.createElement(TextControl,{label:__('Modal-Titel','dkip'),value:a.companyTitle||'',onChange:v=>setA({companyTitle:v})}),
            (!!a.companyEnabled && a.companyMode==='modal') && wp.element.createElement(SelectControl,{label:__('Inhalt-Typ','dkip'),value:a.companyContentType||'rich',options:[{label:'RichText',value:'rich'},{label:'HTML',value:'html'}],onChange:v=>setA({companyContentType:v})}),
            (!!a.companyEnabled && a.companyMode==='modal' && (a.companyContentType||'rich')==='rich') && wp.element.createElement(RichText,{tagName:'div',placeholder:__('Firma-Modal-Inhalt (RichText)','dkip'),value:a.companyRich||'',onChange:v=>setA({companyRich:v})}),
            (!!a.companyEnabled && a.companyMode==='modal' && a.companyContentType==='html') && wp.element.createElement(TextareaControl,{label:__('Firma-Modal-Inhalt (HTML)','dkip'),value:a.companyHTML||'',onChange:v=>setA({companyHTML:v})}),
            (!!a.companyEnabled && a.companyMode==='modal') && wp.element.createElement(TextControl,{label:__('Schliessen-Label','dkip'),value:a.companyClose||'',onChange:v=>setA({companyClose:v})})
          ),

          // Aktionen rechts
          wp.element.createElement(PanelBody,{title:__('Aktionen (rechts)','dkip'),initialOpen:true},
            actions.map((slot,i)=> wp.element.createElement('div',{key:i,className:'dkip-action-slot'},
              wp.element.createElement('h4',{className:'dkip-action-slot__title'}, __('Slot','dkip')+' '+(i+1)),
              wp.element.createElement(SelectControl,{label:__('Modus','dkip'),value:slot.mode||'off',
                options:[
                  {label:__('Deaktiviert','dkip'),value:'off'},
                  {label:__('Link','dkip'),value:'link'},
                  {label:__('Modal','dkip'),value:'modal'},
                  {label:__('Mega-Menue','dkip'),value:'mega'}
                ],
                onChange:v=>setAction(i,{mode:v})
              }),
              wp.element.createElement(SelectControl,{label:__('Icon','dkip'),value:slot.icon||'none',options:ACTION_ICONS,onChange:v=>setAction(i,{icon:v})}),
              wp.element.createElement(TextControl,{label:__('Label','dkip'),value:slot.label||'',onChange:v=>setAction(i,{label:v})}),
              slot.mode==='link' && wp.element.createElement(TextControl,{label:'URL',value:slot.url||'',onChange:v=>setAction(i,{url:v})}),
              slot.mode==='link' && wp.element.createElement(SelectControl,{label:'Target',value:slot.target||'standard',options:[{label:'Standard',value:'standard'},{label:'Neuer Tab',value:'blank'}],onChange:v=>setAction(i,{target:v})}),
              slot.mode==='modal' && wp.element.createElement(TextControl,{label:__('Titel','dkip'),value:slot.title||'',onChange:v=>setAction(i,{title:v})}),
              slot.mode==='modal' && wp.element.createElement(TextControl,{label:__('Schliessen-Label','dkip'),value:slot.closeLabel||'',onChange:v=>setAction(i,{closeLabel:v})}),
              slot.mode==='modal' && wp.element.createElement(SelectControl,{label:__('Inhalt-Typ','dkip'),value:slot.contentType||'rich',options:[{label:'RichText',value:'rich'},{label:'HTML',value:'html'}],onChange:v=>setAction(i,{contentType:v})}),
              (slot.mode==='modal' && (slot.contentType||'rich')==='rich') && wp.element.createElement(RichText,{tagName:'div',className:'dkip-action-content',value:slot.content||'',onChange:v=>setAction(i,{content:v}),placeholder:__('Modal-Inhalt','dkip')}),
              (slot.mode==='modal' && slot.contentType==='html') && wp.element.createElement(TextareaControl,{label:__('HTML-Inhalt','dkip'),value:slot.content||'',onChange:v=>setAction(i,{content:v})}),
              slot.mode==='mega' && wp.element.createElement(Notice,{status:'info',isDismissible:false},__('Links im Panel "Mega-Menue" pflegen.','dkip'))
            ))
          ),
          wp.element.createElement(PanelBody,{title:__('Mega-Menue','dkip'),initialOpen:false},
            wp.element.createElement(SelectControl,{label:__('Spalten','dkip'),value:a.megaColumns||2,onChange:v=>setA({megaColumns:parseInt(v,10)||1}),options:[1,2,3,4].map(n=>({label:String(n),value:n}))}),
            wp.element.createElement(SelectControl,{label:__('Position','dkip'),value:a.megaPosition||'right',options:[{label:__('Rechts','dkip'),value:'right'},{label:__('Links','dkip'),value:'left'},{label:__('Zentriert','dkip'),value:'center'}],onChange:v=>setA({megaPosition:v})}),
            wp.element.createElement(TextControl,{label:__('Breite','dkip'),help:__('CSS-Wert, z.B. 720px oder 80vw','dkip'),value:a.megaWidth||'',onChange:v=>setA({megaWidth:v})}),
            wp.element.createElement(TextControl,{label:__('Hoehe','dkip'),help:__('CSS-Wert, z.B. 70vh','dkip'),value:a.megaHeight||'',onChange:v=>setA({megaHeight:v})}),
            wp.element.createElement(TextControl,{label:__('Min-Breite','dkip'),value:a.megaMinWidth||'',onChange:v=>setA({megaMinWidth:v})}),
            wp.element.createElement(TextControl,{label:__('Max-Breite','dkip'),value:a.megaMaxWidth||'',onChange:v=>setA({megaMaxWidth:v})}),
            wp.element.createElement(TextControl,{label:__('Min-Hoehe','dkip'),value:a.megaMinHeight||'',onChange:v=>setA({megaMinHeight:v})}),
            wp.element.createElement(TextControl,{label:__('Max-Hoehe','dkip'),value:a.megaMaxHeight||'',onChange:v=>setA({megaMaxHeight:v})}),
            wp.element.createElement(MenuEditor,{items:a.megaItems,onChange:v=>setA({megaItems:v})})
          )
        ),

        wp.element.createElement('div',{className:'dkip-hdr','data-centered':a.centered?'1':'0','data-mpos':a.modalPos||'bl','data-mv':a.modalV||'bottom','data-mega-pos':a.megaPosition||'right',style:styleVars},
          wp.element.createElement('div',{className:'dkip-hdr__inner',style:{width:'var(--dkip-width)',maxWidth:'100%'}},
            wp.element.createElement('div',{className:'dkip-hdr__cluster dkip-hdr__cluster--left'}, LogoPreview(), CompanyPreview(),
            ),
            wp.element.createElement('div',{className:'dkip-hdr__spacer'}),
            wp.element.createElement('nav',{className:'dkip-hdr__cluster dkip-hdr__cluster--right','aria-label':__('Aktionen','dkip')}, (function(){
              const items = [];
              actions.forEach(function(slot, idx){
                if (slot.mode === 'off'){ return; }
                const symbol = slot.icon && slot.icon !== 'none' ? slot.icon.charAt(0).toUpperCase() : '*';
                items.push(wp.element.createElement('span',{key:idx,className:'dkip-btn'}, symbol, slot.label ? wp.element.createElement('span',{className:'dkip-btn__label'}, slot.label) : null));
              });
              return items.length ? items : [wp.element.createElement('span',{key:'empty',className:'dkip-btn dkip-btn--ghost'}, __('Keine Aktionen','dkip'))];
            })())          )
        )
      );
    },
    save: function(){ return null; }
  });
})(window.wp);
