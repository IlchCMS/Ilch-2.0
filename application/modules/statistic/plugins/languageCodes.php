<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Statistic\Plugins;

use Ilch\Translator;

/**
 * Resolves ISO 639-1 language codes to their localized display name.
 *
 * The names are stored in the statistic module translation files under the
 * 'lang_' key prefix, so adding a new CMS language only requires a new
 * translation file - no code change.
 */
class LanguageCodes
{
    /**
     * Holds the translator for the active locale.
     *
     * @var Translator
     */
    private Translator $translator;

    /**
     * @param Translator $translator
     */
    public function __construct(Translator $translator)
    {
        $this->translator = $translator;
    }

    /**
     * Returns the localized name for the given language code.
     *
     * @param string $language
     * @return string Empty string if the code is unknown
     */
    public function statisticLanguage(string $language): string
    {
        $key = 'lang_' . $language;

        return $this->translator->getTranslations()[$key] ?? '';
    }
}
