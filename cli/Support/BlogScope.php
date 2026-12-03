<?php
/**
 * Blog scope
 *
 * @package wp-fail2ban/cli
 * @since   6.3.0
 */

declare(strict_types=1);

namespace WP_fail2ban\Plugin\cli\Support;

use WP_fail2ban\CLI\v1\ConflictException;
use WP_fail2ban\CLI\v1\NotFoundException;
use WP_fail2ban\CLI\v1\ValidationException;

defined('ABSPATH') or defined('WP_CLI') or exit; // @codeCoverageIgnore

/**
 * Multisite blog selection for message list, events, and reports (plan sections 6, 7.2, 4, 5).
 */
final class BlogScope
{
    /**
     * Resolve an optional blog id for message list.
     *
     * @param array<string, mixed> $assoc_args
     * @return int|null null means network list on multisite, or the only blog on single-site
     *
     * @throws ValidationException
     * @throws NotFoundException
     * @throws ConflictException
     */
    public static function resolveMessageBlogId(array $assoc_args): ?int
    {
        return self::resolveOptionalBlogId($assoc_args);
    }

    /**
     * Resolve blog scope for event/report queries.
     *
     * Network default is `'all'` (no blog_id predicate). An explicit `--blog_id`
     * or explicit `--url` selects one blog.
     *
     * @param array<string, mixed> $assoc_args
     * @return 'all'|int
     *
     * @throws ValidationException
     * @throws NotFoundException
     * @throws ConflictException
     */
    public static function resolveEventBlog(array $assoc_args)
    {
        $blogId = self::resolveOptionalBlogId($assoc_args);
        return null === $blogId ? 'all' : $blogId;
    }

    /**
     * Report `$blogScope` argument: `-1` for network, positive int for one blog.
     *
     * @param 'all'|int $blog
     */
    public static function toReportBlogScope($blog): int
    {
        return 'all' === $blog ? -1 : $blog;
    }

    /**
     * Blog whose timezone / start_of_week feed rangeForView.
     *
     * Selected blog when scoped; otherwise the main site.
     *
     * @param 'all'|int $blog
     */
    public static function calendarBlogId($blog): int
    {
        if ('all' !== $blog) {
            return $blog;
        }

        if (Runtime::functionExists('get_main_site_id')) {
            $main = get_main_site_id();
            if ($main > 0) {
                return $main;
            }
        }

        return get_current_blog_id();
    }

    /**
     * @param array<string, mixed> $assoc_args
     * @return int|null
     *
     * @throws ValidationException
     * @throws NotFoundException
     * @throws ConflictException
     */
    private static function resolveOptionalBlogId(array $assoc_args): ?int
    {
        $blogIdArg = null;
        if (array_key_exists('blog_id', $assoc_args)) {
            $raw = $assoc_args['blog_id'];
            if (!is_numeric($raw)) {
                throw new ValidationException('Invalid --blog_id.');
            }
            $blogIdArg = (int) $raw;
            if ($blogIdArg <= 0) {
                throw new ValidationException('Invalid --blog_id.');
            }
            if (!self::blogExists($blogIdArg)) {
                throw new NotFoundException('Unknown --blog_id.');
            }
        }

        $urlBlogId = null;
        if (self::hasExplicitUrl()) {
            $urlBlogId = get_current_blog_id();
            if ($urlBlogId <= 0 || !self::blogExists($urlBlogId)) {
                throw new NotFoundException('Explicit --url did not resolve to a known blog.');
            }
        }

        if (null !== $blogIdArg && null !== $urlBlogId && $blogIdArg !== $urlBlogId) {
            throw new ConflictException('--blog_id and --url disagree.');
        }

        if (null !== $blogIdArg) {
            return $blogIdArg;
        }
        if (null !== $urlBlogId) {
            return $urlBlogId;
        }

        return null;
    }

    public static function hasExplicitUrl(): bool
    {
        if (self::argvHasUrl()) {
            return true;
        }

        if (!Runtime::classExists('WP_CLI')) {
            return false;
        }

        $runner = \WP_CLI::get_runner();
        if (!is_object($runner)) {
            return false;
        }

        if (property_exists($runner, 'alias')) {
            $alias = $runner->alias;
            if (is_string($alias) && '' !== $alias) {
                return true;
            }
        }

        if (method_exists($runner, 'get_config')) {
            /** @var callable(): mixed $getConfig */
            $getConfig = [$runner, 'get_config'];
            $config = $getConfig();
            if (is_array($config)
                && isset($config['url'])
                && is_string($config['url'])
                && '' !== $config['url']
            ) {
                return true;
            }
        }

        return false;
    }

    private static function argvHasUrl(): bool
    {
        if (!isset($GLOBALS['argv']) || !is_array($GLOBALS['argv'])) {
            return false;
        }

        foreach ($GLOBALS['argv'] as $arg) {
            if (!is_string($arg)) {
                continue;
            }
            if ('--url' === $arg || 0 === strpos($arg, '--url=')) {
                return true;
            }
        }

        return false;
    }

    private static function blogExists(int $blogId): bool
    {
        if (Runtime::functionExists('get_site')) {
            $site = get_site($blogId);
            return null !== $site && false !== $site;
        }
        if (Runtime::functionExists('get_blog_details')) {
            $details = get_blog_details($blogId);
            return false !== $details && null !== $details;
        }

        return $blogId === get_current_blog_id();
    }
}
