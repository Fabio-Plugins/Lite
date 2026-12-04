<?php
if (!defined('ABSPATH')) {
  exit;
}

$enable_gradients = get_option('fabioai_chatbot_enable_gradients', 'no');
$gradient_style = get_option('fabioai_chatbot_gradient_style', 'soft');

$allowed_gradient_styles = ['soft', 'vivid', 'premium'];

if (!in_array($gradient_style, $allowed_gradient_styles, true)) {
  $gradient_style = 'soft';
}

$shadow_style = get_option('fabioai_chatbot_shadow_style', 'soft');
$allowed_shadow_styles = ['none', 'soft', 'elevated', 'glow'];

if (!in_array($shadow_style, $allowed_shadow_styles, true)) {
  $shadow_style = 'soft';
}

$chatbot_classes = [];

if ($enable_gradients === 'yes') {
  $chatbot_classes[] = 'fabioai-chatbot-gradients-enabled';
  $chatbot_classes[] = 'fabioai-chatbot-gradient-' . $gradient_style;
}

$chatbot_classes[] = 'fabioai-chatbot-shadow-' . $shadow_style;

// Style « capsule » (module assets/capsule), seul style : barre arrondie,
// accueil tapé, pré-questions.
// true quand le chatbot est affiché en mode bulle (barre fixée en bas de l'écran).
$fabioai_capsule_fixed = !empty($fabioai_capsule_fixed);

$chatbot_classes[] = 'fabioai-chatbot-style-capsule';
if ($fabioai_capsule_fixed) {
  $chatbot_classes[] = 'fabioai-chatbot-capsule-fixed';
}
?>
<?php ob_start(); ?>
    <div id="fabioai-chatbot-chat-messages"></div>

    <!-- Loader + timer -->
    <div id="fabioai-chatbot-thinking" style="display:none;">
      <div class="fabioai-chatbot-thinking-icon"></div>
      <div class="fabioai-chatbot-timer">0.0s</div>
    </div>

<?php $fabioai_capsule_panel = ob_get_clean(); ?>
<div id="fabioai-chatbot" class="<?php echo esc_attr(implode(' ', $chatbot_classes)); ?>">
  <?php
  echo fabioai_capsule_render([
    'panel'    => $fabioai_capsule_panel,
    'fixed'    => $fabioai_capsule_fixed,
    'form_id'  => 'fabioai-chatbot-capsule-form',
    'input_id' => 'fabioai-chatbot-capsule-input',
  ]);
  ?>
</div>
