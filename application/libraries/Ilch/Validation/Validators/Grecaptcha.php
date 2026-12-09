<?php

/**
 * @copyright Ilch 2
 * @since 2.1.43
 */

namespace Ilch\Validation\Validators;

use Captcha\GoogleCaptcha;
use Ilch\Registry;

/**
 * Captcha validation class.
 *
 * Accepts the action as first parameter and an optional minimum score,
 * e.g. grecaptcha:submit_form,score=0.7.
 */
class Grecaptcha extends Base
{
    /**
     * Default error key for this validator.
     *
     * @var string
     */
    protected $errorKey = 'validation.errors.grecaptcha.wrongCaptcha';

    /**
     * Runs the validation.
     *
     * @return self
     */
    public function run(): Grecaptcha
    {
        $config = Registry::get('config');

        $score = null;

        foreach ($this->getParameters() ?? [] as $parameter) {
            if (is_string($parameter) && str_starts_with($parameter, 'score=')) {
                $score = (float) substr($parameter, 6);

                break;
            }
        }

        $googlecaptcha = new GoogleCaptcha($config->get('captcha_apikey'), $config->get('captcha_seckey'), (int)$config->get('captcha'));
        $this->setIsValid($googlecaptcha->validate((string) $this->getValue(), $this->getParameter(0), $score ?? 0.5));

        return $this;
    }
}
