# CLAUDE.md : Fabio Chatbot Lite

Dépôt **public** : n'y écrire ni mot de passe, ni clé API, ni information commerciale ou personnelle.

## Rôle de cette version

- Plugin WordPress gratuit (WordPress.org, slug `fabio-ai-chatbot-lite`) : chatbot IA qui répond uniquement à partir du contenu scanné du site (articles, pages, WooCommerce, bbPress, champs personnalisés).
- Public visé : blogs à grosses archives et boutiques à gros catalogue.
- Fournisseurs : OpenAI, Gemini, Mistral, Anthropic, avec la clé API du webmaster.
- La racine du dépôt correspond au `trunk` SVN.

## Différences avec les autres versions

| | Lite (ce dépôt) | Biz (payante, Freemius) |
|---|---|---|
| Scan | manuel + quotidien | + incrémental, réindexation à la modification |
| Commentaires WordPress | non | oui, au choix |
| Tons de réponse | par défaut | + 2 (Friendly, Professional & Serious) |
| Instructions additionnelles / intention d'achat | non | oui |
| Icône personnalisée | non | oui |
| Analytics | 24 dernières heures | 30 jours, tout, dates libres, rapport e-mail |

- La liste publique des différences est dans `readme.txt`, section « Upgrade to Biz » : la tenir à jour.
- Passer de Lite à Biz doit conserver réglages, contenu scanné et historique : ne pas renommer d'identifiants (options, tables) d'un seul côté.
- Les noms de fichiers et de classes diffèrent en Biz : les faire correspondre avant tout portage.
- Autre déclinaison : Fabio Chatbot for PeepSo (un chatbot par groupe PeepSo).
- Ne pas ajouter à Lite une fonction Biz sans décision explicite de Fabien.

## Repères dans le code

| Fichier | Contenu |
|---|---|
| `fabioai-chatbot-lite.php` | constantes, tables, cron, enqueue, réglages, liste des modèles (admin) |
| `includes/class-fabioai-chatbot-shortcodes.php` | rendu, recherche, prompt, appels IA, liste blanche des modèles |
| `includes/class-fabioai-chatbot-scan.php` | scan et segmentation |
| `includes/class-fabioai-chatbot-conversations.php`, `-analytics.php` | analytics |
| `includes/fabioai-extra-content.php` | champs et types personnalisés |
| `includes/fabioai-capsule.php`, `assets/capsule/` | barre capsule (voir son README) |
| `includes/fabioai-visitor-limits.php` | limites par visiteur (10/min, 60/h, 200/jour, 500 caractères), sans réglage ; liste des adresses Cloudflare |
| `includes/stopwords.php` | filtrage local (en, fr, de, it, es, pt) |

## Règles techniques

- PHP 8.0+, WordPress 6.0+.
- Préfixes : `fabioai_chatbot_` (fonctions, options, tables), `FabioAIChatbot_` (classes), `FABIOAI_` (constantes). Tout nouveau fichier porte le préfixe `fabioai-` (exigence du dépôt WordPress.org).
- Sécurité : nonce, contrôle de capacité (`manage_options` en admin), nettoyage en entrée, échappement en sortie, `$wpdb->prepare()`.
- Code, interface, `readme.txt` et changelog en anglais. Les commentaires existants sont en français.
- Version identique à trois endroits : en-tête `Version`, `FABIOAI_CHATBOT_PLUGIN_VERSION`, `Stable tag` du readme.
- Changement de schéma : incrémenter `FABIOAI_CHATBOT_DB_VERSION` (les mises à jour ne relancent pas le hook d'activation).
- Modèles IA : modifier ensemble la liste admin (fichier principal), `$allowed_models` (shortcodes), les valeurs par défaut et le readme. Liste identique à celle de Biz.
- Retirer une fonction : supprimer aussi son code PHP (`get_option`, injection dans le prompt), pas seulement l'interface.
- Nouvel envoi de données à un fournisseur IA ou nouveau stockage : mettre à jour « External services » et « Privacy » du readme.

## Pièges connus

- bbPress : ne jamais mêler `forum`, `topic`, `reply` à d'autres types dans un même `get_posts()`. Requêtes séparées puis fusion.
- `'??????????'` dans `assets/chatbot.js` est **voulu** (« pas compris » dans toutes les langues). Ne pas corriger. S'il change, adapter `HISTORY_SKIP_TEXTS`.
- `formatBotReadableAnswer()` contient une regex peut-être trop spécifique : à tester avant d'y toucher.
- Cache analytics : toute insertion ou purge des conversations doit changer `fabioai_chatbot_conversations_version`.
- Renommage global d'identifiants : protéger d'abord les chemins de fichiers.
- « WooCommerce » est une marque : jamais dans le titre du plugin.
- `Plugin URI` et `Author URI` doivent différer (ou omettre `Plugin URI`).

## Façon de travailler avec Fabien

- Échanger en français, clair et concis, avec avantages et inconvénients.
- Proposer l'approche et attendre sa validation avant de coder.
- Petits lots, un point à la fois, avec la justification de chaque décision, puis une relecture finale.
- Livrer des fichiers **complets**, pas des diffs, vérifiés par `php -l` et `node --check`.
- Listes de modèles et périmètre fonctionnel : recommander, il décide.
- Regrouper les changements plutôt que multiplier les versions.
- Outils : PowerShell et SlikSVN sous Windows. Pour SVN et l'administration serveur : une commande à la fois, attendre le résultat.
- Git : commit directement sur `main`, sans branche.

## Publication WordPress.org (SVN)

1. Copier les fichiers du plugin dans `trunk`, puis commit.
2. `svn copy trunk tags/X.Y.Z`, puis `svn commit -m "Tagging X.Y.Z"`.
3. Vérifier que le tag est identique au `trunk`.

- Sans le tag correspondant au `Stable tag`, la fiche publique ne change pas.
- Ne jamais modifier un tag publié : sortir une nouvelle version.
- Bannières et captures vont dans `/assets/` à la racine SVN, pas dans `trunk`.
- **Ne jamais copier `CLAUDE.md` ni `.gitattributes` dans le SVN** : le zip WordPress.org est construit à partir du tag.
