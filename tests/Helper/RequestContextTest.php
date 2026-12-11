<?php

namespace Woocommerce\Pagarme\Tests\Helper;

use Brain;
use PHPUnit\Framework\TestCase;
use Woocommerce\Pagarme\Helper\RequestContext;

/**
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class RequestContextTest extends TestCase
{
    public function setUp(): void
    {
        parent::setUp();
        Brain\Monkey\setUp();
        $_GET = [];
        $_POST = [];
        $_COOKIE = [];
        $_REQUEST = [];
        $_SERVER['REQUEST_URI'] = '/';
    }

    public function tearDown(): void
    {
        Brain\Monkey\tearDown();
        parent::tearDown();
    }

    public function testFromGlobalsShouldDetectWcApiRequestByPrettyPermalink()
    {
        Brain\Monkey\Functions\stubs(['is_admin' => false]);
        $_SERVER['REQUEST_URI'] = '/wc-api/pagarme-webhook/';

        $this->assertTrue(RequestContext::fromGlobals()->isWcApi());
    }

    public function testFromGlobalsShouldDetectWcApiRequestByQueryString()
    {
        Brain\Monkey\Functions\stubs(['is_admin' => false]);
        $_SERVER['REQUEST_URI'] = '/?wc-api=pagarme-webhook';
        $_GET['wc-api'] = 'pagarme-webhook';

        $this->assertTrue(RequestContext::fromGlobals()->isWcApi());
    }

    public function testFromGlobalsShouldNotDetectWcApiOnRegularFrontRequest()
    {
        Brain\Monkey\Functions\stubs(['is_admin' => false]);
        $_SERVER['REQUEST_URI'] = '/checkout/';

        $context = RequestContext::fromGlobals();

        $this->assertFalse($context->isWcApi());
        $this->assertFalse($context->isAdmin());
    }

    public function testFromGlobalsShouldDetectWcApiRequestSentInThePostBody()
    {
        Brain\Monkey\Functions\stubs(['is_admin' => false]);
        $_POST['wc-api'] = 'pagarme-webhook';

        $this->assertTrue(RequestContext::fromGlobals()->isWcApi());
    }

    public function testFromGlobalsShouldNotDetectWcApiWhenThePathIsOnlyInTheQueryString()
    {
        Brain\Monkey\Functions\stubs(['is_admin' => false]);
        $_SERVER['REQUEST_URI'] = '/checkout/?redirect=/wc-api/pagarme-webhook/';

        $this->assertFalse(RequestContext::fromGlobals()->isWcApi());
    }

    public function testFromGlobalsShouldNotDetectWcApiFromACookie()
    {
        Brain\Monkey\Functions\stubs(['is_admin' => false]);
        $_COOKIE['wc-api'] = 'pagarme-webhook';
        $_REQUEST['wc-api'] = 'pagarme-webhook';

        $this->assertFalse(RequestContext::fromGlobals()->isWcApi());
    }

    public function testFromGlobalsShouldDetectAdminRequest()
    {
        Brain\Monkey\Functions\stubs(['is_admin' => true]);

        $this->assertTrue(RequestContext::fromGlobals()->isAdmin());
    }
}
