<?php

namespace Tests\Unit;

use App\Http\Middleware\RestrictMobileAccess;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class RestrictMobileAccessTest extends TestCase
{
    public function test_mobile_pos_pages_are_allowed_instead_of_redirected_to_the_dashboard(): void
    {
        $request = Request::create('/pos');
        $request->headers->set('Sec-CH-UA-Mobile', '?1');
        $expectedResponse = new Response('POS page');

        $response = (new RestrictMobileAccess())->handle(
            $request,
            fn () => $expectedResponse
        );

        $this->assertSame($expectedResponse, $response);
    }

    public function test_mobile_pos_subroutes_are_allowed(): void
    {
        $request = Request::create('/pos/customers', 'POST');
        $request->headers->set('Sec-CH-UA-Mobile', '?1');
        $expectedResponse = new Response('POS customer endpoint');

        $response = (new RestrictMobileAccess())->handle(
            $request,
            fn () => $expectedResponse
        );

        $this->assertSame($expectedResponse, $response);
    }
}
