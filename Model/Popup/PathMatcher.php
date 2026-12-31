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

namespace RequestDesk\Blog\Model\Popup;

/**
 * Compares a page address with the addresses typed into a popup.
 */
class PathMatcher
{
    /**
     * Whether a path matches any of the patterns. "*" stands for any text.
     *
     * @param string $path
     * @param string[] $patterns
     * @return bool
     */
    public function matches(string $path, array $patterns): bool
    {
        $path = $this->normalize($path);
        foreach ($patterns as $pattern) {
            $regex = str_replace('\*', '.*', preg_quote($this->normalize($pattern), '#'));
            if (preg_match('#^' . $regex . '$#iu', $path) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * One leading slash, no trailing slash, no query string.
     *
     * @param string $path
     * @return string
     */
    private function normalize(string $path): string
    {
        return '/' . trim(explode('?', rawurldecode(trim($path)), 2)[0], '/');
    }
}
