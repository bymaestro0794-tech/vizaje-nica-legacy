<?php
define('BASEPATH', __DIR__);
require __DIR__ . '/../application/helpers/seo_image_helper.php';

function check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$fallback = '/app/img/vizaje-nica-og-hd-2400.jpg';
foreach (array(null, '', '/app/img/fav_icon.png', '/app/img/no-image/no_image-og.webp',
    '/public/i/no_image_214_51_og214x51x1.jpg', '/public/i/no_image_0_0_0.jpg',
    '/public/i/thumbs/version_og214x51x1/og_img.png') as $image) {
    $resolved = vn_resolve_og_image($image, 214, 51);
    check($resolved === array('path' => $fallback, 'width' => 2400, 'height' => 1260), 'Unexpected fallback: ' . $image);
}

$custom = 'https://example.com/public/products/photo.webp?v=1';
check(vn_resolve_og_image($custom, 1200, 1200) === array('path' => $custom, 'width' => 1200, 'height' => 1200), 'Custom image changed');
$size = getimagesize(__DIR__ . '/..' . $fallback);
check($size && $size[0] === 2400 && $size[1] === 1260 && $size['mime'] === 'image/jpeg', 'Invalid fallback image');

class TestOutput
{
    public $status;
    public $body;
    public function set_status_header($status) { $this->status = $status; return $this; }
    public function set_content_type($type, $charset) { return $this; }
    public function set_output($body) { $this->body = $body; return $this; }
}
class CI_Controller
{
    public $output;
    public function __construct() { $this->output = new TestOutput(); }
}
require __DIR__ . '/../application/controllers/frontend/Feedback.php';
$feedback = new Feedback();
$feedback->submit();
check($feedback->output->status === 410, 'Feedback endpoint must be disabled');
check(json_decode($feedback->output->body, true)['accepted'] === false, 'Feedback must not be accepted');
echo "OG image and feedback checks passed\n";
