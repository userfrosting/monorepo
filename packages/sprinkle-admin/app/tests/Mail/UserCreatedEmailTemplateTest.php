<?php

declare(strict_types=1);

/*
 * UserFrosting Admin Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-admin
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-admin/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Admin\Tests\Mail;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

class UserCreatedEmailTemplateTest extends TestCase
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
        $this->assertStringContainsString('visiting Example and using the "Reset password" link', $body);
        $this->assertStringNotContainsString('Example ()', $body);
    }

    private function renderBody(?string $publicUri): string
    {
        $loader = new FilesystemLoader(dirname(__DIR__, 2) . '/templates');
        $template = (new Environment($loader))->load('mail/user-created.html.twig');

        return $template->renderBlock('body', [
            'site' => [
                'title' => 'Example',
                'uri'   => ['public' => $publicUri],
            ],
            'user' => [
                'first_name' => 'Alex',
                'user_name'  => 'alex',
            ],
        ]);
    }
}
