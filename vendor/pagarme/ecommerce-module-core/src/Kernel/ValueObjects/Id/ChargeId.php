<?php

namespace Pagarme\Core\Kernel\ValueObjects\Id;

use Pagarme\Core\Kernel\ValueObjects\AbstractValidString;

class ChargeId extends AbstractValidString
{
    protected function validateValue($value)
    {
        return str_starts_with($value ?? '', 'ch_');
    }
}
