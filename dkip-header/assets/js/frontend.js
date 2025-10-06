(function(){
  var VARS = [
    '--dkip-modal-bg','--dkip-modal-backdrop','--dkip-modal-close','--dkip-modal-head-bg',
    '--dkip-modal-border','--dkip-modal-title','--dkip-modal-ico-bg','--dkip-modal-ico-color',
    '--dkip-modal-ico-r','--dkip-modal-w','--dkip-modal-h'
  ];

  function cloneVars(root, modal){
    if (!root || !modal) { return; }
    var cs = getComputedStyle(root);
    VARS.forEach(function(name){
      var val = cs.getPropertyValue(name);
      if (val) { modal.style.setProperty(name, val.trim()); }
    });
  }

  function getFocusables(modal){
    var dialog = modal.querySelector('.dkip-modal__dialog') || modal;
    var selectors = 'a[href], area[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
    var nodes = dialog.querySelectorAll(selectors);
    var result = [];
    for (var i = 0; i < nodes.length; i++){
      var el = nodes[i];
      if ((el.offsetWidth || el.offsetHeight || el.getClientRects().length) && !el.hasAttribute('aria-hidden')) {
        result.push(el);
      }
    }
    return result;
  }

  var openStack = [];
  var openCount = 0;
  var prevOverflow = '';
  var prevPadding = '';

  function lockScroll(){
    if (openCount === 0){
      var doc = document.documentElement;
      prevOverflow = doc.style.overflow || '';
      prevPadding = doc.style.paddingRight || '';
      var gap = window.innerWidth - doc.clientWidth;
      doc.style.overflow = 'hidden';
      if (gap > 0){ doc.style.paddingRight = gap + 'px'; }
    }
    openCount++;
  }

  function unlockScroll(){
    if (openCount > 0){ openCount--; }
    if (openCount === 0){
      var doc = document.documentElement;
      doc.style.overflow = prevOverflow;
      doc.style.paddingRight = prevPadding;
    }
  }

  function trapTab(e, modal){
    if (e.key !== 'Tab'){ return; }
    var nodes = modal.__dkipFocusables || [];
    if (!nodes.length){
      e.preventDefault();
      var dialog = modal.querySelector('.dkip-modal__dialog') || modal;
      dialog.focus();
      return;
    }
    var first = nodes[0];
    var last = nodes[nodes.length - 1];
    var active = document.activeElement;
    if (e.shiftKey){
      if (active === first || !modal.contains(active)){
        e.preventDefault();
        last.focus();
      }
    } else {
      if (active === last){
        e.preventDefault();
        first.focus();
      }
    }
  }

  function onModalClick(e){
    var modal = e.currentTarget;
    var target = e.target;
    if (!target){ return; }
    if (target === modal || target.hasAttribute('data-dkip-backdrop')){
      e.preventDefault();
      closeModal(modal);
      return;
    }
    var closer = target.closest ? target.closest('[data-dkip-close]') : null;
    if (closer){
      e.preventDefault();
      closeModal(modal);
    }
  }

  function prepareModal(modal, root){
    if (!modal || modal.__dkipPrepared){ return; }
    cloneVars(root, modal);
    modal.setAttribute('aria-hidden', modal.hidden ? 'true' : 'false');
    modal.addEventListener('click', onModalClick, true);
    modal.__dkipPrepared = true;
    modal.__dkipRoot = root;
  }

  function openModal(modal, trigger, root){
    if (!modal){ return; }
    var owner = root || modal.__dkipRoot || (trigger ? trigger.closest('.dkip-hdr') : null);
    if (owner){ cloneVars(owner, modal); }
    prepareModal(modal, owner || document.body);

    modal.hidden = false;
    modal.setAttribute('aria-hidden', 'false');

    var dialog = modal.querySelector('.dkip-modal__dialog');
    var focusTarget = dialog || modal;
    if (!focusTarget.hasAttribute('tabindex')){
      focusTarget.setAttribute('tabindex','-1');
    }

    if (trigger){ trigger.setAttribute('aria-expanded','true'); }
    modal.__dkipTrigger = trigger || null;

    modal.__dkipFocusables = getFocusables(modal);
    var trapHandler = function(e){ trapTab(e, modal); };
    modal.__dkipTrapHandler = trapHandler;
    modal.addEventListener('keydown', trapHandler, true);

    lockScroll();
    try {
      requestAnimationFrame(function(){ focusTarget.focus(); });
    } catch (err) {
      try { focusTarget.focus(); } catch (_){}
    }

    openStack.push(modal);
  }

  function closeModal(modal){
    if (!modal){ return; }
    modal.hidden = true;
    modal.setAttribute('aria-hidden','true');

    if (modal.__dkipTrapHandler){
      modal.removeEventListener('keydown', modal.__dkipTrapHandler, true);
      modal.__dkipTrapHandler = null;
    }

    var trigger = modal.__dkipTrigger;
    if (trigger){
      trigger.setAttribute('aria-expanded','false');
      try { trigger.focus(); } catch (_){}
    }
    modal.__dkipTrigger = null;

    for (var i = openStack.length - 1; i >= 0; i--){
      if (openStack[i] === modal){
        openStack.splice(i,1);
        break;
      }
    }
    unlockScroll();
  }

  function onRootClick(e){
    var trigger = e.target.closest ? e.target.closest('[data-dkip-action]') : null;
    if (!trigger || !this.contains(trigger)){ return; }

    var action = trigger.getAttribute('data-dkip-action');
    if (action !== 'modal' && action !== 'mega'){ return; }

    var targetSelector = trigger.getAttribute('data-dkip-target');
    if (!targetSelector){ return; }

    var modal = null;
    try { modal = document.querySelector(targetSelector); } catch (err) { modal = null; }
    if (!modal){ return; }

    e.preventDefault();
    openModal(modal, trigger, this);
  }

  function onKeydown(e){
    if (e.key === 'Escape' && openStack.length){
      e.preventDefault();
      closeModal(openStack[openStack.length - 1]);
    }
  }

  function boot(){
    document.querySelectorAll('.dkip-hdr').forEach(function(root){
      if (root.__dkipInit){ return; }
      root.__dkipInit = true;

      root.querySelectorAll('.dkip-modal').forEach(function(modal){
        prepareModal(modal, root);
      });

      root.addEventListener('click', onRootClick);
    });
  }

  window.addEventListener('keydown', onKeydown, true);

  if (document.readyState === 'complete' || document.readyState === 'interactive'){ boot(); }
  else { document.addEventListener('DOMContentLoaded', boot); }
})();

