/**
 * Module Capsule : bouton « Match my theme colors » (admin)
 *
 * Lit la page d'accueil du site dans une iframe invisible (même domaine), relève
 * les couleurs réellement affichées (fond, texte, liens, boutons, arrondi des boutons),
 * puis remplit les champs couleur du plugin. Rien n'est enregistré : l'admin vérifie
 * et clique sur « Enregistrer ». Si la page ne peut pas être lue, les couleurs du
 * theme.json (styles globaux) servent de secours.
 *
 * Données (wp_localize_script) : fabioaiCapsuleTheme = { homeUrl, fields, theme, texts }
 */
(function ($, window, document) {
  'use strict';

  var config = window.fabioaiCapsuleTheme;
  if (!config) return;

  var LOAD_TIMEOUT = 15000;

  // ---------- Couleurs ----------

  function parseColor(value) {
    if (!value || typeof value !== 'string') return null;
    value = value.trim().toLowerCase();

    var m = value.match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/);
    if (m) {
      var hex = m[1].length === 3 ? m[1].replace(/(.)/g, '$1$1') : m[1];
      return { r: parseInt(hex.slice(0, 2), 16), g: parseInt(hex.slice(2, 4), 16), b: parseInt(hex.slice(4, 6), 16), a: 1 };
    }

    m = value.match(/^rgba?\(\s*([\d.]+)[\s,]+([\d.]+)[\s,]+([\d.]+)(?:[\s,/]+([\d.]+%?))?\s*\)$/);
    if (m) {
      var a = 1;
      if (m[4] !== undefined) {
        a = m[4].indexOf('%') !== -1 ? parseFloat(m[4]) / 100 : parseFloat(m[4]);
      }
      return { r: Math.round(+m[1]), g: Math.round(+m[2]), b: Math.round(+m[3]), a: a };
    }

    return null;
  }

  function isVisible(c) {
    return !!c && c.a > 0.5;
  }

  function toHex(c) {
    return '#' + [c.r, c.g, c.b].map(function (v) {
      var h = Math.max(0, Math.min(255, Math.round(v))).toString(16);
      return h.length === 1 ? '0' + h : h;
    }).join('');
  }

  // part = part de la couleur a (0 à 1)
  function mix(a, b, part) {
    return { r: a.r * part + b.r * (1 - part), g: a.g * part + b.g * (1 - part), b: a.b * part + b.b * (1 - part), a: 1 };
  }

  function luminance(c) {
    var ch = [c.r, c.g, c.b].map(function (v) {
      v /= 255;
      return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * ch[0] + 0.7152 * ch[1] + 0.0722 * ch[2];
  }

  function contrast(a, b) {
    var l1 = luminance(a);
    var l2 = luminance(b);
    return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
  }

  // ---------- Lecture de la page d'accueil ----------

  var SKIP = '#wpadminbar, #fabioai-chatbot, #fabioai-chatbot-floating-wrapper, .fabioai-capsule';

  function usable(el) {
    return !(el.closest && el.closest(SKIP));
  }

  function firstMatch(doc, selectors, test) {
    for (var i = 0; i < selectors.length; i++) {
      var list = doc.querySelectorAll(selectors[i]);
      for (var j = 0; j < list.length; j++) {
        if (usable(list[j]) && test(list[j])) return list[j];
      }
    }
    return null;
  }

  function readPage(doc) {
    var win = doc.defaultView;
    var style = function (el) { return win.getComputedStyle(el); };
    var result = {};

    // Fond : premier fond opaque parmi les conteneurs principaux.
    var bgEl = firstMatch(doc, ['body', 'html', '.wp-site-blocks', '#page', '.site', '#content', 'main'], function (el) {
      return isVisible(parseColor(style(el).backgroundColor));
    });
    result.background = bgEl ? parseColor(style(bgEl).backgroundColor) : { r: 255, g: 255, b: 255, a: 1 };

    // Texte : un paragraphe du contenu, sinon le body.
    var textEl = firstMatch(doc, ['main p', 'article p', '.entry-content p', 'p', 'body'], function () { return true; });
    result.text = textEl ? parseColor(style(textEl).color) : null;

    // Lien : dans le contenu de préférence (les menus ont souvent la couleur du texte).
    var linkEl = firstMatch(doc, ['main p a', 'article p a', '.entry-content a', 'main a', 'a'], function (el) {
      var c = parseColor(style(el).color);
      return isVisible(c) && !(result.text && toHex(c) === toHex(result.text));
    });
    result.link = linkEl ? parseColor(style(linkEl).color) : null;

    // Bouton : un vrai bouton de la page, sinon des boutons « témoins » ajoutés
    // à la page, qui reçoivent le style des boutons du thème.
    var buttonSelectors = ['.wp-block-button__link', '.wp-element-button', 'button[type="submit"]', 'input[type="submit"]', '.button', '.btn', 'button'];
    var hasBg = function (el) {
      var c = parseColor(style(el).backgroundColor);
      return isVisible(c) && contrast(c, result.background) > 1.3;
    };
    var buttonEl = firstMatch(doc, buttonSelectors, hasBg);

    var probe = null;
    if (!buttonEl) {
      probe = doc.createElement('div');
      probe.style.cssText = 'position:absolute;left:-9999px;top:0;';
      probe.innerHTML = '<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#">Probe</a></div>' +
        '<button type="submit" class="button">Probe</button><input type="submit" value="Probe">';
      (doc.querySelector('main') || doc.body).appendChild(probe);
      var probes = probe.querySelectorAll('a, button, input');
      for (var i = 0; i < probes.length; i++) {
        if (hasBg(probes[i])) {
          buttonEl = probes[i];
          break;
        }
      }
    }

    if (buttonEl) {
      var bs = style(buttonEl);
      result.button = parseColor(bs.backgroundColor);
      result.buttonRadius = parseFloat(bs.borderTopLeftRadius) || 0;
      result.buttonHeight = buttonEl.getBoundingClientRect().height || 0;
    }

    if (probe) probe.remove();

    return result;
  }

  function loadPage() {
    return new Promise(function (resolve, reject) {
      var iframe = document.createElement('iframe');
      iframe.setAttribute('aria-hidden', 'true');
      iframe.tabIndex = -1;
      iframe.style.cssText = 'position:fixed;left:-10000px;top:0;width:1280px;height:900px;border:0;visibility:hidden;';

      var timer = window.setTimeout(function () {
        cleanup();
        reject(new Error('timeout'));
      }, LOAD_TIMEOUT);

      function cleanup() {
        window.clearTimeout(timer);
        if (iframe.parentNode) iframe.parentNode.removeChild(iframe);
      }

      iframe.addEventListener('load', function () {
        // Laisse au thème le temps d'appliquer ses styles et ses polices.
        window.setTimeout(function () {
          try {
            var doc = iframe.contentDocument;
            if (!doc || !doc.body) throw new Error('no document');
            var data = readPage(doc);
            cleanup();
            resolve(data);
          } catch (e) {
            cleanup();
            reject(e);
          }
        }, 400);
      });

      var url = config.homeUrl + (config.homeUrl.indexOf('?') === -1 ? '?' : '&') + 'fabioai_theme_probe=' + Date.now();
      iframe.src = url;
      document.body.appendChild(iframe);
    });
  }

  // ---------- Secours : theme.json ----------

  function resolveThemeValue(value) {
    if (!value || typeof value !== 'string') return null;
    var palette = (config.theme && config.theme.palette) || {};
    var m = value.match(/^var:preset\|color\|([a-z0-9-]+)$/i) || value.match(/var\(--wp--preset--color--([a-z0-9-]+)\)/i);
    if (m && palette[m[1]]) value = palette[m[1]];
    return parseColor(value);
  }

  function readThemeJson() {
    var t = config.theme || {};
    var result = {
      background: resolveThemeValue(t.background) || { r: 255, g: 255, b: 255, a: 1 },
      text: resolveThemeValue(t.text),
      link: resolveThemeValue(t.link),
      button: resolveThemeValue(t.button)
    };
    var radius = parseFloat(t.buttonRadius);
    if (!isNaN(radius) && /px\s*$/.test(String(t.buttonRadius))) result.buttonRadius = radius;
    return result;
  }

  // ---------- Calcul des couleurs du chatbot ----------

  function computeDesign(found) {
    var bg = found.background;
    var dark = luminance(bg) < 0.25;
    var text = isVisible(found.text) ? found.text : (dark ? { r: 241, g: 242, b: 245, a: 1 } : { r: 21, g: 23, b: 28, a: 1 });

    // Accent : couleur des boutons du thème, sinon des liens, sinon du texte.
    var candidates = [found.button, found.link];
    var accent = null;
    for (var i = 0; i < candidates.length; i++) {
      var c = candidates[i];
      if (isVisible(c) && contrast(c, bg) >= 1.8) {
        accent = c;
        break;
      }
    }
    if (!accent) accent = text;

    var design = {
      bubble: accent,
      border: accent,
      button: accent,
      background: bg,
      userBg: mix(accent, bg, dark ? 0.35 : 0.16),
      botBg: mix(text, bg, dark ? 0.1 : 0.05),
      capsuleBorder: mix(text, bg, dark ? 0.24 : 0.13),
      capsuleText: text,
      chipBg: bg
    };

    // Arrondi : boutons très arrondis (pilule) => capsule ronde (32 px, maquette).
    if (typeof found.buttonRadius === 'number') {
      var pill = found.buttonHeight ? found.buttonRadius >= found.buttonHeight / 2 - 1 : found.buttonRadius >= 20;
      design.radius = pill ? 32 : Math.max(0, Math.min(32, Math.round(found.buttonRadius * 2)));
    }

    var out = {};
    Object.keys(design).forEach(function (role) {
      out[role] = role === 'radius' ? design[role] : toHex(design[role]);
    });
    return out;
  }

  // ---------- Champs du formulaire ----------

  function fieldFor(role) {
    var name = config.fields && config.fields[role];
    return name ? $('[name="' + name + '"]') : $();
  }

  function setField($field, value) {
    if (!$field.length) return;
    if ($field.hasClass('wp-color-picker') && typeof $field.wpColorPicker === 'function') {
      $field.wpColorPicker('color', value);
    } else {
      $field.val(value).trigger('change');
    }
  }

  var previous = null;

  function snapshot() {
    var values = {};
    Object.keys(config.fields || {}).forEach(function (role) {
      var $field = fieldFor(role);
      if ($field.length) values[role] = $field.val();
    });
    return values;
  }

  function apply(values) {
    Object.keys(values).forEach(function (role) {
      var $field = fieldFor(role);
      setField($field, values[role]);
      $field.closest('tr').addClass('fabioai-capsule-theme-filled');
    });
  }

  // Bouton « Show / Hide color settings » : affiche ou masque les réglages détaillés.
  $(function () {
    var $toggle = $('#fabioai-capsule-settings-toggle');
    var $section = $('#fabioai-capsule-settings');
    if (!$toggle.length || !$section.length) return;

    $toggle.on('click', function () {
      var open = $section.prop('hidden');
      $section.prop('hidden', !open);
      $toggle.attr('aria-expanded', open ? 'true' : 'false');
      $toggle.text(open ? $toggle.data('label-hide') : $toggle.data('label-show'));
    });
  });

  $(function () {
    var $button = $('#fabioai-capsule-theme-adapt');
    var $undo = $('#fabioai-capsule-theme-undo');
    var $status = $('#fabioai-capsule-theme-status');
    if (!$button.length) return;

    // Surligne brièvement les champs remplis.
    $('<style>.fabioai-capsule-theme-filled th{box-shadow:inset 3px 0 0 #2271b1;padding-left:10px}</style>').appendTo(document.head);

    $button.on('click', function () {
      var texts = config.texts || {};
      $button.prop('disabled', true);
      $status.text(texts.working || '…');

      loadPage()
        .then(function (found) {
          return { found: found, message: texts.done };
        }, function () {
          var found = readThemeJson();
          if (!found.text && !found.link && !found.button) throw new Error('no theme colors');
          return { found: found, message: texts.partial };
        })
        .then(function (res) {
          previous = snapshot();
          apply(computeDesign(res.found));
          $status.text(res.message || '');
          $undo.prop('hidden', false);
        })
        .catch(function () {
          $status.text(texts.failed || '');
        })
        .then(function () {
          $button.prop('disabled', false);
        });
    });

    $undo.on('click', function () {
      if (!previous) return;
      apply(previous);
      $('.fabioai-capsule-theme-filled').removeClass('fabioai-capsule-theme-filled');
      previous = null;
      $undo.prop('hidden', true);
      $status.text((config.texts && config.texts.undone) || '');
    });
  });
})(jQuery, window, document);
