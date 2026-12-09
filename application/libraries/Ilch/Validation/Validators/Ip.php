<?php

/**
 * @copyright Ilch 2
 * @since 2.2.23
 */

namespace Ilch\Validation\Validators;

/**
 * IP address validation class.
 *
 * Accepts an optional parameter to restrict the IP version:
 *  - 'ipv4' only accepts IPv4 addresses
 *  - 'ipv6' only accepts IPv6 addresses
 */
class Ip extends Base
{
    /**
     * Default error key for this validator.
     *
     * @var string
     */
    protected $errorKey = 'validation.errors.ip.noValidIp';

    /**
     * Runs the validation.
     *
     * @return self
     */
    public function run(): Ip
    {
        $value = $this->getValue();

        if ($value === '') {
            $this->setIsValid(true);

            return $this;
        }

        $flags = 0;
        if ($this->getParameter(0) === 'ipv4') {
            $flags = FILTER_FLAG_IPV4;
        } elseif ($this->getParameter(0) === 'ipv6') {
            $flags = FILTER_FLAG_IPV6;
        }

        $this->setIsValid((bool) filter_var($value, FILTER_VALIDATE_IP, $flags));

        return $this;
    }
}
