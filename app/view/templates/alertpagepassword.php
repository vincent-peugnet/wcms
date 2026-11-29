<?php $this->layout('layout_alert', ['type' => 'pagepassword', 'subtitle' => $subtitle]) ?>


<?php $this->start('alert') ?>


    <form action="<?= $this->url('pagereadpost', ['page' => $pageid]) ?>" method="post">
        <label for="pagepassword">Page password</label>
        <input type="password" name="pagepassword" id="pagepassword" autofocus required>
        <input type="submit" value="OK">
    </form>


<?php $this->stop() ?>
