
<?php
if (!session_id())
    session_start();
$is_logged_in = !empty($_SESSION['eom_google_user']);
?>
<?php if (!empty($_SESSION['eom_google_user'])): ?>
    <p>Ви увійшли як: <?= esc_html($_SESSION['eom_google_user']['email']); ?></p>
    <a href="<?= esc_url(home_url('/?eom_logout=1')); ?>">Вийти</a>
<?php endif; ?>
 <?php if ($is_logged_in): ?>
<!-- ===== SEARCH ===== -->
<div class="eom-search-wrapper">
    <input type="text" id="employee-search" placeholder="🔎 Пошук працівника..." autocomplete="off">
    <ul id="search-suggestions" class="search-suggestions"></ul>
</div>

<!-- ===== SLIDER ===== -->
<div class="eom-slider-container swiper">
    <div class="swiper-wrapper">

        <?php foreach ($employees as $index => $employee): ?>
            <div 
                class="swiper-slide"
                data-index="<?= $index; ?>"
                data-name="<?= esc_attr(strtolower($employee['full_name'])); ?>"
            >
                <div class="employee-card">

                    <div class="employee-image">
                        <img 
                            src="<?= esc_url($employee['avatar_url']); ?>" 
                            alt="<?= esc_attr($employee['full_name']); ?>"
                            style="width:100%; height:auto; border-radius:10px;"
                        >
                    </div>

                    <h3><?= esc_html($employee['full_name']); ?></h3>

                    <?php if (!empty($employee['department']['name'])): ?>
                        <p class="employee-department"><?= esc_html($employee['department']['name']); ?></p>
                    <?php endif; ?>

                    <?php if (!empty($employee['position']['name'])): ?>
                        <p class="employee-position"><?= esc_html($employee['position']['name']); ?></p>
                    <?php endif; ?>

                    <label class="anonymous-label">
                        <input type="checkbox" class="anonymous-checkbox">
                        Проголосувати анонімно
                    </label>

                    <button 
                        class="vote-btn"
                        data-email="<?= esc_attr($employee['email']); ?>"
                        data-name="<?= esc_attr($employee['full_name']); ?>">
                        Проголосувати
                    </button>

                </div>
            </div>
        <?php endforeach; ?>

    </div>

    <!--<div class="swiper-pagination"></div>-->
    <div class="swiper-button-next"></div>
    <div class="swiper-button-prev"></div>
</div>

<!-- ================= MODAL ================= -->
<div id="vote-modal" class="eom-modal" style="display:none;">
    <div class="eom-modal-content">

        <span class="eom-close">&times;</span>

        <h3 id="modal-employee-name"></h3>

        <textarea 
            id="gratitude-text"
            placeholder="За що дякуєте?"
            rows="4"
        ></textarea>

        <div class="value-type-wrapper">
            <label>
                <input type="radio" name="value_type" value="Ми команда">
                Ми команда
            </label>

            <label>
                <input type="radio" name="value_type" value="Ми живемо за цінностями">
                Ми живемо за цінностями
            </label>

            <label>
                <input type="radio" name="value_type" value="Ми працюємо заради пацієнта">
                Ми працюємо заради пацієнта
            </label>
        </div>

        <button id="confirm-vote">Проголосувати</button>

    </div>
</div>
<?php else: ?>
        <p>Щоб проголосувати, увійдіть через Google:</p>
        <button id="google-login-btn">Увійти через Google</button>
<?php endif; ?>
    