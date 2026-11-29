<?php $this->layout('layout_alert', ['type' => 'notpublished', 'subtitle' => $subtitle]) ?>

<?php $this->start('alert') ?>


<?php if ($user->isvisitor() && Wcms\Config::notpublishedpass())  : ?>

    <p>
        <?php $this->insert('macro_alertform', ['id' => $page->id()]) ?>
    </p>

<?php endif ?>

<?php $this->stop() ?>

