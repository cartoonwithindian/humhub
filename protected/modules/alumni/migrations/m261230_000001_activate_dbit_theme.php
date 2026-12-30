<?php

use humhub\components\Migration;

/**
 * Activates the bundled DBIT Alumni child theme after the module is installed.
 *
 * Fresh HumHub installs default to the core HumHub theme, which does not load
 * the branded views and SCSS shipped with this module. Only switch the theme
 * when no custom theme has been selected yet (or the core default or the legacy
 * renamed SRCC theme path is active), so an administrator's explicit theme
 * choice is never overwritten.
 */
class m261230_000001_activate_dbit_theme extends Migration
{
    public function safeUp()
    {
        $themePath = realpath(__DIR__ . '/../themes/dbit-alumni');
        if ($themePath === false || !is_file($themePath . '/scss/variables.scss')) {
            return;
        }

        $coreThemePath = realpath(Yii::getAlias('@humhub/themes/HumHub'));
        $currentTheme = (string) Yii::$app->settings->get('theme');
        $currentThemeNormalized = str_replace('\\', '/', rtrim($currentTheme, '/'));
        $isLegacyTheme = $currentThemeNormalized !== ''
            && str_ends_with($currentThemeNormalized, '/themes/srcc-alumni');

        if (!empty($currentTheme) && $currentTheme !== $coreThemePath && !$isLegacyTheme) {
            return;
        }

        Yii::$app->settings->set('theme', $themePath);
        Yii::$app->settings->delete('themeParents');
    }

    public function safeDown()
    {
        // Keep the active theme; reverting the module should not change site styling.
    }
}
