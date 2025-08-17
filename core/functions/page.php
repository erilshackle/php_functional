<?php

$title = '';
$active = 0;
$meta = [];
$headtags = '';

/**
 * Use @layout.php to use layout and appy to your page
 * @param string $layout   '../layout/' 
 * @param mixed $pageTitle
 * @param mixed $baseUri
 * @throws \Exception
 * @return void
 */
function layout($layoutFolder, $pageTitle = '', string $baseUri = '/')
{
    global $title, $uri_base, $active;
    if (!is_dir(DIR_LAYOUTS . '/' . trim($layoutFolder, '/'))) {
        throw new Exception($layoutFolder . ' is not a valid directory in layout folder');
    }
    $header = DIR_LAYOUTS . '/' . trim($layoutFolder, '/') . '/header.php';
    $footer = DIR_LAYOUTS . '/' . trim($layoutFolder, '/') . '/footer.php';

    $title = trim($pageTitle);
    $uri_base = trim($baseUri, '/');

    register_shutdown_function(
        function ($layout) use ($header, $footer) {
            if ($GLOBALS['trhownException'] ?? false) {
                ob_end_clean();
                return;
            }

            global $head, $meta, $headtags;
            $content = ob_get_clean();

            if (preg_match('#<head[^>]*>(.*?)</head>#is', $content, $matches)) {
                $head = $headtags = $matches[1];
                $content = str_replace($matches[0], '', $content);
            }

            extract([
                'app' => &$app,
                'title' => title(),
                'headtags' => $head,
                'metatags' => metadata(),
                'url' => url(),
            ]);


            include_once $header;
            echo $content;
            if (file_exists($footer)) {
                include_once $footer;
            }
        },
        $layoutFolder
    );
    ob_start();
}

function page_layout($layout, $title = '', $baseUrl = '/', $meta = [])
{
    metadata($meta);
    return layout($layout, $title, $baseUrl);
}

function page_title($_title, $activeIndex = -1)
{
    global $title, $active;
    $active = $activeIndex;
    $title = empty($title) ? $_title : "$_title | $title";
}

function actived(): string
{
    global $active;
    static $index = 1;
    return $active === $index++ ? ' active ' : '';
}

function title()
{
    global $title;
    return $title;
}

function head()
{
    global $headtags;
    return $headtags;
}


/**
 * Summary of metadata
 * @param array{
 * title?:string,
 * description?: string,
 * image?: string,
 * keywords?: string,
 * author?: string,
 * robots?: string,
 * canonical?: string,
 * lang?: string,
 * charset?: string,
 * theme_color?: string,
 * image?: string,
 * twitter?: string,
 * og?: array{
 *    title?:string,
 *    description?: string,
 *    image?: string,
 *    url?: string,
 *  }
 * } $meta Array associativo de metadados
 * @return null|string if no parameter is passed then it will render the metadata
 */
function metadata(?array $metas = null)
{
    global $meta;
    static $cachedRender = null;

    if (empty($meta)) {
        $meta = [
            'title' => title(),
            'description' => '',
            'keywords' => '',
            'author' => '',
            'robots' => 'index, follow',
            'canonical' => '',
            'lang' => 'pt',
            'theme_color' => '#ffffff',
            'image' => '',
            'twitter' => '',
            'og' => [
                'title' => '',
                'description' =>  '',
                'image' =>  '',
                'url' => ($_SERVER['REQUEST_SCHEME'] ?? 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '')
            ],
            'extra' => [],
        ];
    }

    if ($metas === null && is_array($meta) && !empty($meta)) {

        if ($cachedRender) {
            return $cachedRender;
        }

        // render meta
        $html = [];
        $html[] = "<meta name=\"description\" content=\"" . htmlspecialchars($meta['description']) . "\">";
        $html[] = "<meta name=\"keywords\" content=\"" . htmlspecialchars($meta['keywords']) . "\">";
        $html[] = "<meta name=\"author\" content=\"" . htmlspecialchars($meta['author']) . "\">";
        $html[] = "<meta name=\"robots\" content=\"" . htmlspecialchars($meta['robots']) . "\">";
        $html[] = "<meta name=\"theme-color\" content=\"" . htmlspecialchars($meta['theme_color']) . "\">";

        if (!empty($meta['canonical'])) {
            $html[] = "<link rel=\"canonical\" href=\"" . htmlspecialchars($meta['canonical']) . "\">";
        }

        foreach ($meta['og'] as $key => $value) {
            if (!empty($value)) {
                $html[] = "<meta property=\"og:{$key}\" content=\"" . htmlspecialchars($value) . "\">";
            }
        }

        if (!empty($meta['twitter'])) {
            $html[] = "<meta name=\"twitter:card\" content=\"summary_large_image\">";
            $html[] = "<meta name=\"twitter:title\" content=\"" . htmlspecialchars($meta['title']) . "\">";
            $html[] = "<meta name=\"twitter:description\" content=\"" . htmlspecialchars($meta['description']) . "\">";
            $html[] = "<meta name=\"twitter:image\" content=\"" . htmlspecialchars($meta['image']) . "\">";
            $html[] = "<meta name=\"twitter:site\" content=\"" . htmlspecialchars($meta['twitter']) . "\">";
        }

        foreach ($meta['extra'] as $name => $value) {
            $html[] = "<meta name=\"" . htmlspecialchars($name) . "\" content=\"" . htmlspecialchars($value) . "\">";
        }

        return $cachedRender = implode("\n\t", $html) . "\n";
    }

    foreach ($metas ?? [] as $key => $value) {
        if (array_key_exists($key, $meta)) {
            $meta[$key] = $value;
        } elseif (array_key_exists($key, $meta['og'])) {
            $meta['og'][$key] = $value;
        } else {
            $meta['extra'][$key] = $value;
        }
    }

    foreach ($metas['og'] ?? [] as $key => $value) {
        if (array_key_exists($key, $meta['og'])) {
            $meta['og'][$key] = $value;
        }
    }

    // export meta
    $meta = array_merge((array) $meta, $metas);
}
