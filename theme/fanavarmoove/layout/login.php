<?php
defined('MOODLE_INTERNAL') || die();
?>
<?php echo $OUTPUT->doctype() ?>
<html <?php echo $OUTPUT->htmlattributes(); ?>>
<head>
    <title><?php echo $OUTPUT->page_title(); ?></title>
    <?php echo $OUTPUT->standard_head_html(); ?>
</head>
<body <?php echo $OUTPUT->body_attributes(); ?>>
<?php echo $OUTPUT->standard_top_of_body_html(); ?>

<div id="page-wrapper">
    <div id="page">
        <div id="page-content">
            <?php
            // === مهم: این خروجی MUSTACHE لاگین ما را درج می‌کند ===
            echo $OUTPUT->main_content();
            ?>
        </div>
    </div>
</div>

<?php
// رندرر ما روی صفحه لاگین این دو تا را خودکار خالی می‌دهد.
// گذاشتنشان مشکلی ندارد و در صفحات دیگر هم همخوان می‌ماند.
echo $OUTPUT->standard_footer_html();
echo $OUTPUT->standard_end_of_body_html();
?>
</body>
</html>
