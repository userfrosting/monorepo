<?php

declare(strict_types=1);

/*
 * UserFrosting Core Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-core
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-core/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Core\Tests\Unit\Middlewares;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;
use UserFrosting\Sprinkle\Core\Core;
use UserFrosting\Sprinkle\Core\Error\ExceptionHandlerMiddleware;
use UserFrosting\Sprinkle\Core\Middlewares\FramingProtectionMiddleware;

class FramingProtectionMiddlewareTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function testProcessAddsFramingHeadersToErrorResponses(): void
    {
        $request = Mockery::mock(ServerRequestInterface::class);
        $response = new Response(500);
        /** @var Mockery\MockInterface&RequestHandlerInterface $handler */
        $handler = Mockery::mock(RequestHandlerInterface::class)
            ->shouldReceive('handle')->with($request)->once()->andReturn($response)
            ->getMock();

        $result = (new FramingProtectionMiddleware())->process($request, $handler);

        $this->assertSame(500, $result->getStatusCode());
        $this->assertSame("frame-ancestors 'self'", $result->getHeaderLine('Content-Security-Policy'));
        $this->assertSame('SAMEORIGIN', $result->getHeaderLine('X-Frame-Options'));
    }

    public function testProcessPreservesExistingFramingPolicies(): void
    {
        $request = Mockery::mock(ServerRequestInterface::class);
        $response = (new Response())
            ->withHeader('Content-Security-Policy', "default-src 'self'")
            ->withHeader('X-Frame-Options', 'DENY');
        /** @var Mockery\MockInterface&RequestHandlerInterface $handler */
        $handler = Mockery::mock(RequestHandlerInterface::class)
            ->shouldReceive('handle')->with($request)->once()->andReturn($response)
            ->getMock();

        $result = (new FramingProtectionMiddleware())->process($request, $handler);

        $this->assertSame(
            ["default-src 'self'", "frame-ancestors 'self'"],
            $result->getHeader('Content-Security-Policy')
        );
        $this->assertSame('DENY', $result->getHeaderLine('X-Frame-Options'));
    }

    public function testMiddlewareWrapsExceptionHandler(): void
    {
        $middlewares = (new Core())->getMiddlewares();

        $this->assertSame(
            [ExceptionHandlerMiddleware::class, FramingProtectionMiddleware::class],
            array_slice($middlewares, -2)
        );
    }
}
