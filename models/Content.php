<?php

namespace DevCarl\Models;

use DevCarl\Common\Services\CustomFieldValues;
use DevCarl\Common\Utils\FileUtils;
use DevCarl\Common\Utils\UrlUtils;
use DevCarl\Services\CommentService;

class Content
{
    protected $pms_db;
    protected $commentService;
    protected $siteContext;

    public $id;
    public $comment;
    public $itemComments = [];
    public $num_comments = 0;
    public $images = [];
    public $files = [];
    public $videos = [];

    /**
     * Constructor to initialize the database and website properties.
     *
     * @param object $db The database connection object.
     * @param object|null $siteContext The website object.
     */
    public function __construct($db, $siteContext)
    {
        $this->pms_db = $db;
        $this->siteContext = $siteContext;
    }

    /**
     * Content type naming the media folder (public/medias/{type}/) and the
     * comment item type.
     */
    public function getContentType(): string
    {
        return $this instanceof Article ? 'article' : 'page';
    }

    /**
     * Value of a custom field (Articles › Custom fields) in the language of the page, as stored: raw text, to
     * escape, null when the field is empty or unknown. A list of items reads every value in one go.
     *
     *     <?php echo HtmlUtils::escape($myArticle->field('price')); ?>
     */
    public function field(string $name): ?string
    {
        $reader = CustomFieldValues::of($this->pms_db);

        return $reader !== null && (int) $this->id > 0
            ? $reader->value($this->getContentType(), (int) $this->id, $name)
            : null;
    }

    /**
     * Every custom field of the content in its order, by identifier: label in the language of the page, type,
     * value (as field() gives it), whether the default theme shows it and the unit of a number.
     * CustomFieldValues::html() gives a value formatted for a page.
     *
     * @return array<string,array{label: string, type: string, value: ?string, shown: bool, unit: string}>
     */
    public function fields(): array
    {
        $reader = CustomFieldValues::of($this->pms_db);

        return $reader !== null && (int) $this->id > 0
            ? $reader->fields($this->getContentType(), (int) $this->id)
            : [];
    }

    /**
     * The photos of the gallery of the content, from a rank (an article shows its first photo beside its text): the
     * big size, opened in the viewer, and the medium one, shown in the grid (the big one when the medium is missing),
     * with their widths for a srcset and the size of the file shown. A photo without its big file is left out.
     *
     * @param int $from Rank of the first photo.
     * @return array[] ['big', 'big_w', 'medium', 'medium_w', 'w', 'h', 'label'] for each photo.
     */
    public function getGallery($from = 0)
    {
        $gallery = [];
        $type = $this->getContentType();
        foreach (array_slice(array_values($this->images ?? []), max(0, (int) $from)) as $row) {
            $files = [];
            foreach (['big', 'medium'] as $size) {
                $path = FileUtils::preferredImagePath(SYSBASE . 'public/medias/' . $type . '/' . $size . '/' . (int) $row['id'] . '/' . basename((string) $row['file']));
                $dimensions = is_file($path) ? @getimagesize($path) : false;
                if (is_array($dimensions) && !empty($dimensions[0]) && !empty($dimensions[1])) {
                    $files[$size] = ['url' => FileUtils::publicFileUrl($path), 'w' => (int) $dimensions[0], 'h' => (int) $dimensions[1]];
                }
            }
            if (!isset($files['big'])) {
                continue;
            }
            $shown = $files['medium'] ?? $files['big'];
            $gallery[] = [
                'big' => $files['big']['url'],
                'big_w' => $files['big']['w'],
                'medium' => $shown['url'],
                'medium_w' => $shown['w'],
                'w' => $shown['w'],
                'h' => $shown['h'],
                'label' => trim((string) ($row['label'] ?? ''))
            ];
        }
        return $gallery;
    }

    /**
     * Get the path of the main image for the content.
     *
     * @param string $size The size of the image (e.g., 'big').
     * @param bool $full_url Whether to return the full URL or just the path.
     * @param int $min_w The minimum width required for the image.
     * 
     * @return string The path or URL to the main image, or an empty string if the image width is less than $min_w.
     */
    public function getMainImagePath($size = 'big', $full_url = false, $min_w = 0)
    {
        $imgpath = null;
        $images = $this->images ?? [];

        if (!empty($images)) {
            $row = $images[0];
            $type = $this->getContentType();
            $size = in_array($size, ['big', 'medium', 'small'], true) ? $size : 'big';
            $path = 'medias/' . $type . '/' . $size . '/' . (int) $row['id'] . '/' . basename((string) $row['file']);
            $publicRoot = SYSBASE . 'public/';
            $full_path = FileUtils::preferredImagePath($publicRoot . $path);

            if (file_exists($full_path)) {
                $s = @getimagesize($full_path);
                if (!is_array($s) || $s[0] < $min_w) {
                    return null;
                }
            } else {
                return null;
            }

            $imgpath = FileUtils::publicFileUrl($full_path);

            if ($full_url) {
                $imgpath = UrlUtils::getUrl(true) . $imgpath;
            }
        }
        return $imgpath;
    }

    /**
     * Main image of the content for the previews of the social networks: the big size (else the medium one) in its
     * own format, never its WebP copy, with its size, type and label (FileUtils::shareImage()).
     *
     * @return array{path: string, width: int, height: int, type: string, alt: string}|null Path from the root of
     *         the site; null without a readable image.
     */
    public function getShareImage()
    {
        $images = $this->images ?? [];
        if (empty($images)) {
            return null;
        }
        $row = $images[0];
        $type = $this->getContentType();
        foreach (['big', 'medium'] as $size) {
            $file = SYSBASE . 'public/medias/' . $type . '/' . $size . '/' . (int) $row['id'] . '/' . basename((string) $row['file']);
            $image = FileUtils::shareImage($file);
            if ($image !== null) {
                $image['path'] = FileUtils::publicFileUrl($image['path']);
                $image['alt'] = trim((string) ($row['label'] ?? ''));
                return $image['path'] !== '' ? $image : null;
            }
        }
        return null;
    }

    /**
     * Get the details of the main image including path, label, width, and height.
     *
     * @param string $size The size of the image (e.g., 'big').
     * @param bool $full_url Whether to return the full URL or just the path.
     * 
     * @return array An associative array containing image details such as path, label, width, and height.
     */
    public function getMainImage($size = 'big', $full_url = false)
    {
        $mainImg = ['path' => '', 'label' => '', 'w' => 0, 'h' => 0];
        $images = $this->images ?? [];

        if (!empty($images)) {
            $imgRow = $images[0];
            $type = $this->getContentType();
            $size = in_array($size, ['big', 'medium', 'small'], true) ? $size : 'big';
            $path = 'medias/' . $type . '/' . $size . '/' . (int) $imgRow['id'] . '/' . basename((string) $imgRow['file']);
            $publicRoot = SYSBASE . 'public/';
            $abspath = FileUtils::preferredImagePath($publicRoot . $path);
            if (file_exists($abspath)) {
                $s = @getimagesize($abspath);
                if (!is_array($s)) {
                    return $mainImg;
                }
                $mainImg['w'] = $s[0];
                $mainImg['h'] = $s[1];
                $mainImg['label'] = $imgRow['label'];
                $mainImg['path'] = FileUtils::publicFileUrl($abspath);
                
                if ($full_url) {
                    $mainImg['path'] = UrlUtils::getUrl(true) . $mainImg['path'];
                }
            }
        }
        return $mainImg;
    }
    
    /**
     * Get the details of the main video including path, label, width, and height.
     *
     * @param bool $full_url Whether to return the full URL or just the path.
     * 
     * @return array An associative array containing video details such as path, label.
     */
    public function getMainVideo($full_url = false)
    {
        $mainVid = ['path' => '', 'label' => ''];
        $videos = $this->videos ?? [];

        if (!empty($videos)) {
            $vidRow = $videos[0];
            $type = $this->getContentType();
            $path = 'medias/' . $type . '/other/' . (int) $vidRow['id'] . '/' . basename((string) $vidRow['file']);
            $abspath = SYSBASE . 'public/' . $path;
            if (file_exists($abspath)) {
                $mainVid['label'] = $vidRow['label'];
                $webm_path = SYSBASE . 'public/' . preg_replace('/\.\w+$/', '.webm', $path);
                $mainVid['path'] = FileUtils::publicFileUrl(file_exists($webm_path) ? $webm_path : $abspath);
                
                if ($full_url) {
                    $mainVid['path'] = UrlUtils::getUrl(true) . $mainVid['path'];
                }
            }
        }
        return $mainVid;
    }

    /**
     * Load comments for the current content (e.g., page or article).
     */
    public function loadComments()
    {
        $this->commentService = new CommentService($this->pms_db);
        $itemType = $this->getContentType();
        $this->itemComments = $this->commentService->getComments($itemType, $this->id);
        $this->num_comments = count($this->itemComments);
    }
}
