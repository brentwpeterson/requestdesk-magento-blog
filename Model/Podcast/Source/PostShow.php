<?php
/**
 * RequestDesk Blog - Podcast Show Choice on a Post
 *
 * @category  RequestDesk
 * @package   RequestDesk_Blog
 */

declare(strict_types=1);

// phpcs:disable Generic.Files.LineLength.TooLong

namespace RequestDesk\Blog\Model\Podcast\Source;

/**
 * Shows for the post form, with "not an episode" first.
 */
class PostShow extends Shows
{
    /**
     * @inheritdoc
     */
    public function toOptionArray(): array
    {
        return array_merge(
            [['value' => '', 'label' => (string) __('Not a podcast episode')]],
            parent::toOptionArray()
        );
    }
}
