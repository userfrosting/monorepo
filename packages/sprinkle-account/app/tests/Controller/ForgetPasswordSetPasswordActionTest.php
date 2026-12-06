<?php

declare(strict_types=1);

/*
 * UserFrosting Account Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-account
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-account/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Account\Tests\Controller;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use UserFrosting\Sprinkle\Account\Authenticate\EmailOtpProvider;
use UserFrosting\Sprinkle\Account\Authenticate\Interfaces\EmailVerificationProvider;
use UserFrosting\Sprinkle\Account\Database\Models\User;
use UserFrosting\Sprinkle\Account\Database\Models\UserVerification;
use UserFrosting\Sprinkle\Account\Tests\AccountTestCase;
use UserFrosting\Sprinkle\Core\Testing\RefreshDatabase;
use UserFrosting\Sprinkle\Core\Throttle\Throttler;
use UserFrosting\Sprinkle\Core\Throttle\ThrottleRule;

class ForgetPasswordSetPasswordActionTest extends AccountTestCase
{
    use RefreshDatabase;
    use MockeryPHPUnitIntegration;

    /**
     * Setup test database for controller tests
     */
    public function setUp(): void
    {
        parent::setUp();
        $this->refreshDatabase();
    }

    public function testSetPassword(): void
    {
        /** @var User */
        $user = User::factory()->create();

        // Setup mock verification provider
        $emailVerification = Mockery::mock(EmailVerificationProvider::class)
            ->shouldReceive('validate')->once()->with(Mockery::any(), 'potatoCode')->andReturn(true)
            ->getMock();
        $this->getContainer()->set(EmailVerificationProvider::class, $emailVerification);

        // Create request with method and url and fetch response
        $request = $this->createJsonRequest('POST', '/account/forgot-password/set-password', [
            'email'     => $user->email,
            'password'  => 'testSetPassword',
            'passwordc' => 'testSetPassword',
            'code'      => 'potatoCode',
        ]);
        $response = $this->handleRequest($request);

        // Assert response status & body
        $this->assertResponseStatus(200, $response);
        $this->assertJsonResponse([
            'title'       => 'Account password updated',
            'description' => '',
        ], $response);
    }

    public function testSetPasswordWithFailedVerification(): void
    {
        /** @var User */
        $user = User::factory()->create();

        $verification = (new UserVerification())->storeCode($user, '123456', 300);

        // Setup mock that simulates a persisted failed-attempt update.
        $emailVerification = Mockery::mock(EmailVerificationProvider::class)
            ->shouldReceive('validate')->once()->with(Mockery::any(), 'potatoCode')
            ->andReturnUsing(function () use ($verification): bool {
                UserVerification::query()->whereKey($verification->getKey())->increment('failed_attempts');

                return false;
            })
            ->getMock();
        $this->getContainer()->set(EmailVerificationProvider::class, $emailVerification);

        // Create request with method and url and fetch response
        $request = $this->createJsonRequest('POST', '/account/forgot-password/set-password', [
            'email'     => $user->email,
            'password'  => 'testSetPassword',
            'passwordc' => 'testSetPassword',
            'code'      => 'potatoCode',
        ]);
        $response = $this->handleRequest($request);

        // Assert response status & body
        $this->assertResponseStatus(400, $response);
        $this->assertJsonResponse([
            'title'       => 'Invalid Password Reset Token',
            'description' => 'This password reset request could not be found, or has expired.',
            'status'      => '400',
        ], $response);
        $this->assertSame(1, $verification->fresh()?->failed_attempts);
    }

    public function testSetPasswordIsThrottledAfterFailedOtpAttempts(): void
    {
        /** @var User */
        $user = User::factory()->create();
        (new UserVerification())->storeCode($user, '999999', 300);

        $remoteAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';

        try {
            $throttler = $this->ci?->get(Throttler::class);
            $throttler->addThrottleRule('otp.attempt.email', new ThrottleRule('data', 3600, [
                2 => 10,
            ]));
            $throttler->addThrottleRule('otp.attempt.ip', new ThrottleRule('ip', 3600, [
                2 => 10,
            ]));
            $this->ci?->set(EmailVerificationProvider::class, $this->ci->get(EmailOtpProvider::class));

            foreach (['000000', '000001'] as $code) {
                $request = $this->createJsonRequest('POST', '/account/forgot-password/set-password', [
                    'email'     => $user->email,
                    'password'  => 'testSetPassword',
                    'passwordc' => 'testSetPassword',
                    'code'      => $code,
                ]);
                $response = $this->handleRequest($request);

                $this->assertResponseStatus(400, $response);
            }

            $request = $this->createJsonRequest('POST', '/account/forgot-password/set-password', [
                'email'     => $user->email,
                'password'  => 'testSetPassword',
                'passwordc' => 'testSetPassword',
                'code'      => '000002',
            ]);
            $response = $this->handleRequest($request);

            $this->assertResponseStatus(429, $response);
        } finally {
            if ($remoteAddress === null) {
                unset($_SERVER['REMOTE_ADDR']);
            } else {
                $_SERVER['REMOTE_ADDR'] = $remoteAddress;
            }
        }
    }

    public function testSetPasswordWithFailedValidation(): void
    {
        // Create request with method and url and fetch response
        $request = $this->createJsonRequest('POST', '/account/forgot-password/set-password');
        $response = $this->handleRequest($request);

        // Assert response status & body
        $this->assertJsonResponse('Validation error', $response, 'title');
        $this->assertResponseStatus(400, $response);
    }
}
