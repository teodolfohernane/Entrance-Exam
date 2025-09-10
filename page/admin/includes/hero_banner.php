<?php
// Reusable green hero/banner for IT pages
// Usage:
//   $hero_title = 'Title';
//   $hero_subtitle = 'Subtitle';
//   $hero_actions_html = '<a>...</a>'; // optional HTML for actions
//   $hero_right_image_src = '../../assets/img/illustrations/rocket-white.png'; // optional image
//   include __DIR__ . '/hero_banner.php';

$__hero_title = isset($hero_title) ? (string)$hero_title : 'Title';
$__hero_subtitle = isset($hero_subtitle) ? (string)$hero_subtitle : '';
$__hero_actions_html = isset($hero_actions_html) ? (string)$hero_actions_html : '';
$__hero_right_image_src = isset($hero_right_image_src) ? (string)$hero_right_image_src : '';
$__hero_right_image_class = isset($hero_right_image_class) && is_string($hero_right_image_class)
    ? $hero_right_image_class
    : 'hidden sm:block absolute right-8 top-1/2 -translate-y-1/2 transform rotate-[28deg] origin-center w-36 h-36 md:w-44 md:h-44 object-contain drop-shadow-lg pointer-events-none select-none';
?>
<section class="relative overflow-hidden rounded-2xl p-8 mb-6 shadow-lg" style="background-color: #10b981; color: white; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);">
    <!-- Circular gradient glow effect -->
    <div class="absolute left-1/4 top-1/2 transform -translate-x-1/2 -translate-y-1/2 w-32 h-32 rounded-full" style="background: radial-gradient(circle, rgba(134, 239, 172, 0.4) 0%, rgba(187, 247, 208, 0.2) 50%, transparent 100%);"></div>
    
    <!-- Remove pattern overlay for cleaner look -->
    
    <div class="relative flex items-center justify-between">
        <div class="flex-1">
            <h2 class="text-2xl sm:text-3xl font-semibold text-white mb-1"><?php echo htmlspecialchars($__hero_title); ?></h2>
            <?php if ($__hero_subtitle !== ''): ?>
            <p class="text-white text-base"><?php echo htmlspecialchars($__hero_subtitle); ?></p>
            <?php endif; ?>
            <?php if ($__hero_actions_html !== ''): ?>
            <div class="mt-4">
                <?php echo $__hero_actions_html; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php if ($__hero_right_image_src !== ''): ?>
        <div class="hidden sm:block relative">
            <img src="<?php echo htmlspecialchars($__hero_right_image_src); ?>" alt="Banner Art" class="w-28 h-28 md:w-36 md:h-36 object-cover rounded-full drop-shadow-lg" />
        </div>
        <?php endif; ?>
    </div>
</section>


