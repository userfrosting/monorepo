<?php

declare(strict_types=1);

/*
 * UserFrosting Account Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-account
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-account/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Account\Tests\Authenticate;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class EmailOtpTemplateTest extends TestCase
{
    public function testSiteNameIsLinkedWhenPublicUriIsConfigured(): void
    {
        $body = $this->renderBody('https://example.com');

        $this->assertStringContainsString('<a href="https://example.com">Example</a>', $body);
    }

    public function testSiteNameIsPlainTextWhenPublicUriIsMissing(): void
    {
        $body = $this->renderBody(null);

        $this->assertStringNotContainsString('href=""', $body);
        $this->assertStringContainsString('access your account with Example.', $body);
    }

    private function renderBody(?string $publicUri): string
    {
        $loader = new FilesystemLoader(dirname(__DIR__, 2) . '/templates');
        $template = (new Environment($loader))->load('mail/code.html.twig');

        return $template->renderBlock('body', [
            'site' => [
                'title' => 'Example',
                'email' => 'help@example.com',
                'uri'   => ['public' => $publicUri],
            ],
            'user'       => ['first_name' => 'Alex'],
            'code'       => '123456',
            'timeout'    => 15,
            'date'       => new DateTimeImmutable('2026-01-01T12:00:00Z'),
            'user_agent' => [
                'platform' => 'Test OS',
                'browser'  => 'Test Browser',
                'version'  => '1.0',
                'ip'       => '127.0.0.1',
            ],
        ]);
    }
}
