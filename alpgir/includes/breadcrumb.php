<?php
function breadcrumb($items = []) {
    ?>
    <div class="breadcrumb">
        <div class="container">
            <ul>
                <li><a href="<?php echo BASE_URL; ?>"><i class="fas fa-home"></i> خانه</a></li>
                <?php foreach ($items as $item): ?>
                <li>
                    <?php if (isset($item['url'])): ?>
                    <a href="<?php echo $item['url']; ?>"><?php echo $item['title']; ?></a>
                    <?php else: ?>
                    <span class="current"><?php echo $item['title']; ?></span>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php
}