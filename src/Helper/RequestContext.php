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
        return new self(is_admin(), self::isWcApiRequest());
    }

    /**
     * Cookies are left out on purpose (as WordPress does for query vars), and
     * only the path of the URI is matched, so a "/wc-api/" inside the query
     * string does not count.
     */
    private static function isWcApiRequest(): bool
    {
        if (isset($_GET[self::WC_API_QUERY_VAR]) || isset($_POST[self::WC_API_QUERY_VAR])) {
            return true;
        }
        $requestUri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
        $path = (string) parse_url($requestUri, PHP_URL_PATH);

        return false !== strpos($path, self::WC_API_PATH);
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
