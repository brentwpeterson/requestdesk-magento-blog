<?php
/**
 * Copyright (c) 2025 Content Basis LLC
 *
 * This source file is subject to the Open Software License (OSL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available at https://opensource.org/licenses/OSL-3.0
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 * @author    Content Basis LLC
 * @copyright Copyright (c) 2025 Content Basis LLC
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License 3.0
 */
declare(strict_types=1);

namespace RequestDesk\Blog\Test\Unit\Model\Popup;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RequestDesk\Blog\Model\Popup\PathMatcher;

class PathMatcherTest extends TestCase
{
    #[DataProvider('cases')]
    public function testMatches(string $path, string $pattern, bool $expected): void
    {
        $this->assertSame($expected, (new PathMatcher())->matches($path, [$pattern]));
    }

    public static function cases(): array
    {
        return [
            'exact' => ['/contact', '/contact', true],
            'slashes and case do not matter' => ['/Contact/', 'contact', true],
            'not a prefix match' => ['/contact-us', '/contact', false],
            'star covers what is below' => ['/services/seo/audit', '/services/*', true],
            'star needs the folder' => ['/services', '/services/*', false],
            'star in the middle' => ['/men/sale.html', '*sale*', true],
            'a dot is a dot' => ['/salexhtml', '/sale.html', false],
            'home' => ['/', '/', true],
            'home only' => ['/about', '/', false],
            'query string is ignored' => ['/contact?utm=1', '/contact', true],
        ];
    }

    public function testNoPatternsMatchNothing(): void
    {
        $this->assertFalse((new PathMatcher())->matches('/', []));
    }
}
