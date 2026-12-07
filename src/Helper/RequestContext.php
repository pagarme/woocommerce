<?php

namespace Woocommerce\Pagarme\Helper;

if (!function_exists('add_action')) {
    exit(0);
}

/**
 * Describes the kind of request being served so the plugin can load
 * only the controllers that the request can actually use.
 */
final class RequestContext
{
    private const WC_API_QUERY_VAR = 'wc-api';

    private const WC_API_PATH = '/wc-api/';

    /** @var bool */
    private $admin;

    /** @var bool */
    private $wcApi;

    public function __construct(bool $admin, bool $wcApi)
    {
        $this->admin = $admin;
        $this->wcApi = $wcApi;
    }

    public static function fromGlobals(): self
    {
        $requestUri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
        $isWcApi = isset($_REQUEST[self::WC_API_QUERY_VAR])
            || false !== strpos($requestUri, self::WC_API_PATH);

        return new self(is_admin(), $isWcApi);
    }

    public function isAdmin(): bool
    {
        return $this->admin;
    }

    public function isWcApi(): bool
    {
        return $this->wcApi;
    }
}
