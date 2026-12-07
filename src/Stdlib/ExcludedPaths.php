<?php declare(strict_types=1);

namespace Analytics\Stdlib;

/**
 * Find the excluded path that matches a url path.
 *
 * Same syntax as the exception paths of the module Bot Challenge: a path is a
 * prefix, a leading star matches the end of any path, and a star inside
 * matches any characters.
 */
class ExcludedPaths
{
    /**
     * @return string|null The first excluded path that matches.
     */
    public static function find(string $path, array $excludedPaths): ?string
    {
        foreach ($excludedPaths as $excludedPath) {
            $excludedPath = (string) $excludedPath;
            if ($excludedPath !== '' && $excludedPath[0] === '*') {
                $segment = rtrim(substr($excludedPath, 1), '/');
                if ($segment === '') {
                    continue;
                }
                if (strpos($segment, '*') !== false) {
                    if (fnmatch('*' . $segment, $path) || fnmatch('*' . $segment . '/*', $path)) {
                        return $excludedPath;
                    }
                    continue;
                }
                if (substr($path, -strlen($segment)) === $segment
                    || strpos($path, $segment . '/') !== false
                ) {
                    return $excludedPath;
                }
                continue;
            }
            $prefix = rtrim($excludedPath, '/');
            if ($prefix === '') {
                continue;
            }
            if ($path === $prefix
                || strpos($path, $prefix . '/') === 0
            ) {
                return $excludedPath;
            }
        }
        return null;
    }
}
