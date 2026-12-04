/**
 * Module Capsule
 *
 * - Message d'accueil tapé automatiquement dans le champ de saisie (rotation des phrases).
 * - Pré-questions : un clic remplit le champ et envoie le formulaire du chatbot.
 * - Panneau de conversation au-dessus de la barre, croix pour le fermer,
 *   et en mode bulle, croix pour réduire la capsule en un petit bouton rond.
 *
 * Le module ne connaît rien du chatbot : il envoie le formulaire (événement « submit »)
 * et le plugin fait le reste. Voir assets/capsule/README.md pour le reporter.
 *
 * API : window.FabioaiCapsule.init(root, options)
 *       window.FabioaiCapsule.bindChips(container, form, input)
 */
(function (window, document) {
  'use strict';

  var NS = 'fabioai-capsule';
  var TYPE_DELAY = 55;   // ms entre deux lettres (maquette)
  var PAUSE_TICKS = 30;  // pause en fin de phrase, en nombre de lettres
  var MINIMIZED_KEY = NS + '-minimized';

  function prefersReducedMotion() {
    try {
      return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    } catch (e) {
      return false;
    }
  }

  function submitForm(form) {
    if (typeof form.requestSubmit === 'function') {
      form.requestSubmit();
      return;
    }
    var event;
    try {
      event = new Event('submit', { bubbles: true, cancelable: true });
    } catch (e) {
      event = document.createEvent('Event');
      event.initEvent('submit', true, true);
    }
    form.dispatchEvent(event);
  }

  // Pré-questions : remplit le champ et envoie le formulaire.
  function bindChips(container, form, input) {
    if (!container || !form || !input) return;

    container.addEventListener('click', function (e) {
      var chip = e.target.closest ? e.target.closest('.' + NS + '-chip') : null;
      if (!chip || !container.contains(chip)) return;

      var question = chip.getAttribute('data-question') || '';
      if (!question) return;

      input.value = question;
      submitForm(form);
    });
  }

  // Texte tapé dans le placeholder, en boucle sur les phrases.
  function startTyping(input, phrases) {
    if (!input || !phrases || !phrases.length) return;

    if (prefersReducedMotion()) {
      input.placeholder = phrases[0];
      return;
    }

    var q = 0;
    var n = 0;
    var timer = null;

    function render() {
      var full = phrases[q];
      var shown = full.slice(0, Math.min(n, full.length));
      input.placeholder = shown + (n <= full.length ? '|' : '');
    }

    function tick() {
      if (n < phrases[q].length + PAUSE_TICKS) {
        n++;
      } else {
        q = (q + 1) % phrases.length;
        n = 0;
      }
      render();
    }

    function start() {
      if (timer || input.value || document.activeElement === input) return;
      timer = window.setInterval(tick, TYPE_DELAY);
    }

    function stop() {
      if (timer) {
        window.clearInterval(timer);
        timer = null;
      }
      // Pendant la saisie : la phrase complète, sans curseur clignotant.
      input.placeholder = phrases[q];
    }

    input.addEventListener('focus', stop);
    input.addEventListener('blur', function () {
      if (!input.value) {
        n = 0;
        start();
      }
    });

    document.addEventListener('visibilitychange', function () {
      if (document.hidden) {
        if (timer) {
          window.clearInterval(timer);
          timer = null;
        }
      } else {
        start();
      }
    });

    render();
    start();
  }

  function readMinimized() {
    try {
      return window.sessionStorage.getItem(MINIMIZED_KEY) === '1';
    } catch (e) {
      return false;
    }
  }

  function writeMinimized(value) {
    try {
      if (value) {
        window.sessionStorage.setItem(MINIMIZED_KEY, '1');
      } else {
        window.sessionStorage.removeItem(MINIMIZED_KEY);
      }
    } catch (e) {
      // Stockage bloqué : la capsule se réaffichera simplement à la page suivante.
    }
  }

  /**
   * options :
   * - phrases    : phrases tapées dans le champ
   * - hasHistory : function () -> bool, la conversation contient-elle des messages ?
   * - onOpen     : function () appelée à l'ouverture du panneau
   * - labels     : { show, hide, close, minimize }
   */
  function init(root, options) {
    if (!root || root.getAttribute('data-capsule-ready') === '1') return null;
    root.setAttribute('data-capsule-ready', '1');

    options = options || {};
    var labels = options.labels || {};
    var hasHistory = typeof options.hasHistory === 'function' ? options.hasHistory : function () { return false; };

    var panel = root.querySelector('.' + NS + '-panel');
    var form = root.querySelector('.' + NS + '-bar');
    var input = root.querySelector('.' + NS + '-input');
    var toggle = root.querySelector('.' + NS + '-toggle');
    var closeButton = root.querySelector('.' + NS + '-close');
    var launcher = root.querySelector('.' + NS + '-launcher');
    var chips = root.querySelector('.' + NS + '-chips');
    var fixed = root.classList.contains(NS + '-fixed');

    var isOpen = false;

    function refresh() {
      var history = hasHistory();
      root.classList.toggle(NS + '-has-history', history);
      root.classList.toggle(NS + '-open', isOpen);

      if (toggle) {
        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        toggle.setAttribute('aria-label', isOpen ? (labels.hide || 'Hide conversation') : (labels.show || 'Show conversation'));
        // Sans conversation, l'icône est décorative : on la retire de la tabulation.
        toggle.tabIndex = history ? 0 : -1;
      }

      if (closeButton) {
        // Mode intégré, panneau fermé : la croix n'a rien à fermer.
        closeButton.hidden = !isOpen && !fixed;
        closeButton.setAttribute('aria-label', isOpen ? (labels.close || 'Close conversation') : (labels.minimize || 'Minimize chatbot'));
      }
    }

    function setOpen(open) {
      isOpen = !!open && !!panel;
      if (panel) panel.hidden = !isOpen;
      refresh();

      if (isOpen && typeof options.onOpen === 'function') {
        options.onOpen();
      }
    }

    function setMinimized(minimized) {
      if (!fixed || !launcher) return;
      root.classList.toggle(NS + '-minimized', minimized);
      launcher.hidden = !minimized;
      writeMinimized(minimized);
    }

    // Une question envoyée (saisie ou pré-question) ouvre la conversation.
    // Écoute en phase de capture sur la capsule (parent du formulaire) : elle passe
    // avant le gestionnaire du chatbot, quand le champ n'est pas encore vidé.
    if (form && input) {
      root.addEventListener('submit', function (e) {
        if (e.target === form && input.value.trim()) {
          setOpen(true);
        }
      }, true);
    }

    // Un clic dans la barre (ou l'arrivée dans le champ au clavier) rouvre
    // l'historique de la conversation, sans attendre une nouvelle question.
    var suppressOpen = false;

    function focusInputQuietly() {
      if (!input) return;
      suppressOpen = true;
      input.focus();
      suppressOpen = false;
    }

    function openHistory() {
      if (!isOpen && hasHistory()) setOpen(true);
    }

    if (input) {
      input.addEventListener('focus', function () {
        if (!suppressOpen) openHistory();
      });
    }

    if (form) {
      form.addEventListener('click', function (e) {
        var button = e.target.closest ? e.target.closest('button') : null;
        if (!button) openHistory();
      });
    }

    if (toggle) {
      toggle.addEventListener('click', function () {
        if (hasHistory()) {
          setOpen(!isOpen);
        } else if (input) {
          input.focus();
        }
      });
    }

    if (closeButton) {
      closeButton.addEventListener('click', function () {
        if (isOpen) {
          setOpen(false);
          focusInputQuietly();
          return;
        }
        if (fixed) {
          setMinimized(true);
          if (launcher) launcher.focus();
        }
      });
    }

    if (launcher) {
      launcher.addEventListener('click', function () {
        setMinimized(false);
        if (input) input.focus();
      });
    }

    root.addEventListener('keydown', function (e) {
      if ((e.key === 'Escape' || e.key === 'Esc') && isOpen) {
        setOpen(false);
        focusInputQuietly();
      }
    });

    bindChips(chips, form, input);
    startTyping(input, options.phrases || []);

    if (fixed && readMinimized()) {
      setMinimized(true);
    }

    setOpen(false);

    return {
      open: function () { setOpen(true); },
      close: function () { setOpen(false); },
      refresh: refresh
    };
  }

  window.FabioaiCapsule = {
    init: init,
    bindChips: bindChips
  };
})(window, document);
