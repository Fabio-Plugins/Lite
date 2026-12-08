# Module Capsule

Barre de saisie « capsule » (maquette « Final · Grand écran 1440 px »), message
d'accueil tapé automatiquement dans le champ, et 2 pré-questions réglables dans l'admin.

Le module ne touche pas au moteur du chatbot : il affiche la capsule, et un clic
sur une pré-question remplit le champ puis envoie le formulaire du chatbot.

## Fichiers

| Fichier | Rôle |
| --- | --- |
| `includes/fabioai-capsule.php` | Options, champs d'admin, chargement CSS/JS, rendu HTML |
| `assets/capsule/capsule.css` | Styles de la capsule (police du thème) |
| `assets/capsule/capsule.js` | Accueil tapé, pré-questions, panneau, réduction |
| `assets/capsule/theme-adapt.js` | Bouton admin « Match my theme colors » |

## Reporter dans un autre plugin Fabio

1. Copier les 3 fichiers ci-dessus aux mêmes emplacements.
2. Remplacer partout dans ces 3 fichiers `fabioai` par le préfixe du plugin
   (fonctions PHP, constantes, classes CSS, `window.FabioaiCapsule`),
   puis corriger `FABIOAI_CAPSULE_OPTION_PREFIX` dans `fabioai-capsule.php` :
   c'est le préfixe des options du plugin (ex. `fabiosales_chatbot_`).
   Le groupe de réglages utilisé est `<préfixe des options>settings`.
3. Dans le fichier principal du plugin :
   - `require_once` de `includes/fabioai-capsule.php` (dans `plugins_loaded`) ;
   - dans la fonction d'enqueue front, avant le script du chatbot :
     `$capsule = xxx_capsule_enqueue( PLUGIN_URL, PLUGIN_PATH, 'handle-du-css-principal' );`
     et ajouter `$capsule` aux dépendances du script du chatbot ;
   - ajouter `'capsule' => xxx_capsule_get_front_data()` aux données `wp_localize_script` ;
   - dans le bloc `:root` des couleurs, ajouter
     `xxx_capsule_css_vars( [ 'accent' => couleur du bouton d'envoi, 'background' => fond du chatbot ] )`.
4. Dans la page d'admin : appeler `xxx_capsule_admin_prequestion_rows()` sous le message
   d'accueil. La capsule est le seul style (plus de réglage « Chat bar style ») : masquer
   les réglages de l'ancienne bulle ronde (couleur et position) sans les supprimer.
   Dans le tableau des couleurs : `xxx_capsule_admin_theme_row()` puis la ligne de
   l'icône et `xxx_capsule_admin_launcher_row()` (taille du bouton rond) en tête, puis `xxx_capsule_admin_toggle_open()` (bouton « Show color settings »,
   réglages masqués par défaut), les lignes de couleurs, dégradé et ombre,
   `xxx_capsule_admin_design_rows( 'classe-des-champs-couleur' )`, et enfin
   `xxx_capsule_admin_toggle_close()`.
   Dans l'enqueue admin (page de réglages seulement) :
   `xxx_capsule_admin_enqueue( PLUGIN_URL, PLUGIN_PATH, [ rôle => nom du champ ] )`,
   rôles : bubble, border, background, userBg, botBg, button, capsuleBorder,
   capsuleText, chipBg, radius (un rôle absent est ignoré).
5. Dans le gabarit du chatbot, en style capsule : mettre la zone de messages
   (en premier), le loader et le lien de contact dans une variable, puis
   `echo xxx_capsule_render([ 'panel' => $html, 'fixed' => $mode_bulle, 'form_id' => …, 'input_id' => … ]);`.
   Voir `templates/chatbot-interface.php`.
6. En mode bulle, la fonction qui affiche la bulle rend le gabarit avec `fixed = true`
   à la place de la bulle ronde (voir `render_floating_bubble()`). L'icône personnalisée
   de la bulle (option `<préfixe>bubble_icon`) remplace l'icône de la capsule.
   Le réglage d'ombre du plugin peut piloter `--xxx-capsule-shadow` (voir la fin de `chatbot.css`).
7. Dans le JS du chatbot (voir la fin de `assets/chatbot.js`) :
   - le formulaire et le champ se cherchent aussi par leurs ids « capsule » ;
   - en style capsule, ne pas ajouter le message d'accueil à la conversation ;
   - appeler `window.XxxCapsule.init(root, { phrases, hasHistory, onOpen })` ;
   - appeler `capsuleApi.refresh()` après chaque sauvegarde de la conversation.

## Comportement

- Mode bulle : capsule fixée en bas au centre. La conversation s'ouvre au-dessus
  dès la première question. La croix ferme la conversation, puis réduit la capsule
  en un bouton rond (mémorisé pendant la session de navigation).
- Mode intégré : la capsule est le bas de la boîte de chat, la croix n'apparaît que
  lorsque la conversation est ouverte.
- Un clic dans la barre (ou l'icône bulle à gauche) rouvre une conversation existante.
- Accueil tapé : une phrase par ligne du message d'accueil (5 au plus), 55 ms par lettre,
  arrêt quand le champ a le focus, texte fixe si le visiteur a réduit les animations.

## « Match my theme colors »

Le bouton charge la page d'accueil dans une iframe invisible (même domaine) et lit
les styles réellement affichés : fond, texte, liens, boutons (un bouton témoin est
ajouté si la page n'en a pas) et arrondi des boutons. Il en déduit les couleurs du
chatbot (accent = boutons, sinon liens), remplit les champs, et propose « Undo ».
Si la page ne peut pas être lue, il se rabat sur les couleurs du theme.json.
Rien n'est enregistré avant « Save Changes ».
