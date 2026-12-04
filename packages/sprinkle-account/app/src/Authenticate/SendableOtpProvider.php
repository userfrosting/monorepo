<?php

declare(strict_types=1);

/*
 * UserFrosting Account Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-account
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-account/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Account\Authenticate;

use UserFrosting\Config\Config;
use UserFrosting\Sprinkle\Account\Authenticate\Interfaces\MFAProvider;
use UserFrosting\Sprinkle\Account\Database\Models\Interfaces\UserInterface;
use UserFrosting\Sprinkle\Account\Database\Models\Interfaces\UserVerificationInterface;
use UserFrosting\Sprinkle\Core\Throttle\Throttler;
use UserFrosting\Sprinkle\Core\Throttle\ThrottlerDelayException;

/**
 * Abstract class for One-Time Password (OTP) providers. This class uses a
 * sendable code (e.g., email, SMS) that is stored in the database for
 * authentication purposes.
 */
abstract class SendableOtpProvider implements MFAProvider
{
    /**
     * Inject Dependencies.
     *
     * @param UserVerificationInterface $model     The model to use to store verification codes
     * @param Config                    $config    The config service
     * @param Throttler                 $throttler The request throttler
     */
    public function __construct(
        protected UserVerificationInterface $model,
        protected Config $config,
        protected Throttler $throttler,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function generate(UserInterface $user, ?int $timeout = null): void
    {
        // Remove any expired or existing verifications for this user
        $this->model->forUser($user)->delete();
        $this->model->clearExpired();

        // Generate a new code
        $code = $this->generateCode();

        // Set default timeout if not provided
        $timeout = $timeout ?? $this->config->getInt('otp.timeout', 600);

        // Create a new token record
        $this->model->storeCode($user, $code, $timeout);

        // Send the code to the user
        $this->sendCode($user, $code, $timeout);
    }

    /**
     * {@inheritDoc}
     */
    public function validate(UserInterface $user, string|int $code): bool
    {
        $this->throttle($user);

        $isValid = $this->model->validateCode($user, $code);

        // Log failed attempts to the throttler
        if (!$isValid) {
            $requestData = ['email' => $user->email];
            $this->throttler->logEvent('otp.attempt.email', $requestData);
            $this->throttler->logEvent('otp.attempt.ip', $requestData);
        }

        return $isValid;
    }

    /**
     * Enforce rate limits for attempts to validate an OTP.
     *
     * @throws ThrottlerDelayException If either rate limit has been reached.
     */
    protected function throttle(UserInterface $user): void
    {
        $requestData = ['email' => $user->email];
        foreach (['otp.attempt.email', 'otp.attempt.ip'] as $throttleSlug) {
            $delay = $this->throttler->getDelay($throttleSlug, $requestData);
            if ($delay > 0) {
                $exception = new ThrottlerDelayException();
                $exception->setDelay($delay);

                throw $exception;
            }
        }
    }

    /**
     * Generate a new random code.
     *
     * @return string
     */
    protected function generateCode(): string
    {
        return (string) random_int(100000, 999999);
    }

    /**
     * Send the generated code to the user.
     *
     * @param UserInterface $user
     * @param string        $code
     * @param int           $timeout The timeout for the code, in seconds
     */
    abstract protected function sendCode(UserInterface $user, string $code, int $timeout): void;
}
