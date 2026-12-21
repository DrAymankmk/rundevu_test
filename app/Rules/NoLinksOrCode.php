<?php

namespace App\Rules;

use App\Support\SpamInputGuard;
use Illuminate\Contracts\Validation\Rule;

class NoLinksOrCode implements Rule
{
    /** @var bool */
    private $allowEmailDomain;

    public function __construct(bool $allowEmailDomain = false)
    {
        $this->allowEmailDomain = $allowEmailDomain;
    }

    /**
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        if ($value === null || $value === '') {
            return true;
        }

        if (! is_string($value) && ! is_numeric($value)) {
            return false;
        }

        return ! SpamInputGuard::containsLinkOrCode((string) $value, $this->allowEmailDomain);
    }

    /**
     * @return string
     */
    public function message()
    {
        return __('main.book_demo_no_links_or_code');
    }
}
