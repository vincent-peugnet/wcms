<?php $this->layout('layout_back', ['title' => 'media', 'stylesheets' => [$css . 'back.css', $css . 'media.css', $cssfont], 'theme' => $theme]) ?>

<?php $this->start('page') ?>

<?php $this->insert('backtopbar', ['user' => $user, 'tab' => 'media', 'pagelist' => $pagelist]) ?>

<?php $this->insert('mediamenu', ['user' => $user, 'pathlist' => $pathlist, 'mediaopt' => $mediaopt, 'maxuploadsize' => $maxuploadsize, 'filtercode' => $filtercode, 'optimizeimage' => $optimizeimage]) ?>

<main class="media">

    <aside id="explorer" class="toggle-panel-container">
        <input id="showmediatreepanel" name="showmediatreepanel" value="1" class="toggle-panel-toggle" type="checkbox" form="workspace-form" <?= $workspace->showmediatreepanel() === true ? 'checked' : '' ?>>
        <label for="showmediatreepanel" class="toggle-panel-label"><span><i class="fa fa-folder"></i></span></label>
        <div class="toggle-panel">
            <h2>Explorer</h2>
            <div class="toggle-panel-content">
                <table id="dirlist">
                    <?php foreach ($foldercrumb as $folder) : ?>
                        <tr class="<?= $folder->selected ? 'selected' : '' ?>">
                            <td class="filename">
                                <a href="<?= $mediaopt->getpathaddress($folder->path) ?>">
                                    <?= str_repeat('&nbsp;&nbsp;&nbsp;', $folder->deepness) ?>
                                    <?php if ($folder->open) : ?>
                                        <i class="fa fa-folder-open-o"></i>
                                    <?php else : ?>
                                        <i class="fa fa-folder-o"></i>
                                    <?php endif ?>
                                    <?= $folder->name ?>
                                </a>
                            </td>
                            <td class="filecount"><?= $folder->filecount ?></td>
                        </tr>
                    <?php endforeach ?>
                </table>
            </div>        
        </div>
    </aside>

    <aside id="filter" class="toggle-panel-container">

        <input id="showmediaoptionspanel" name="showmediaoptionspanel" value="1" class="toggle-panel-toggle" type="checkbox" form="workspace-form" <?= !$workspace->collapsemenu() && $workspace->showmediaoptionspanel() === true ? 'checked' : '' ?>>
        <label for="showmediaoptionspanel" class="toggle-panel-label"><span><i class="fa fa-filter"></i></span></label>
        
        <div class="toggle-panel">
            <h2>Filters</h2>
            <div class="toggle-panel-content">
                <form action="" method="get" class="flexcol">
                    <fieldset class="flexcol">
                        <legend>Type</legend>
                        <?php 
                            $optionlist = Wcms\Media::MEDIA_TYPES; 
                            $checkedlist = $mediaopt->type();
                            foreach ($optionlist as $option) :
                        ?>
                        <p class="field">
                            <label for="<?= $option ?>"><?= $option ?></label>
                            <input type="checkbox" name="type[]" id="<?= $option ?>" value="<?= $option ?>" <?= in_array($option, $checkedlist) ? "checked" : "" ?>>
                        </p>
                        <?php endforeach ?>
                    </fieldset>
                    <fieldset class="flexcol">
                        <legend>Sort</legend>
                        <p class="field">
                            <label for="sortby">Sort by</label>    
                            <select name="sortby" id="sortby">
                                <?= options(Wcms\Modelmedia::MEDIA_SORTBY, $mediaopt->sortby()) ?>
                            </select>
                        </p>
                        <p class="field">
                            <label for="asc">ascending</label>
                            <input type="radio" name="order" id="asc" value="1" <?= $mediaopt->order() == 1 ? 'checked' : '' ?>>
                        </p>
                        <p class="field">
                            <label for="desc">descending</label>
                            <input type="radio" name="order" id="desc" value="-1" <?= $mediaopt->order() == -1 ? 'checked' : '' ?>>
                        </p>
                    </fieldset>
                    <p class="field submit-field">
                        <input type="hidden" name="path" value="<?= $mediaopt->path() ?>">
                        <input type="submit" value="filter" class="filter">
                    </p>
                </form>
            </div>
        </div>
    </aside>

    <section>

        <h2>
            /<?= $mediaopt->dir() ?>
            (<?= count($medialist) ?>)
            <?php if($mediaopt->isfiltered()) : ?>
                <span class="badge filter">
                    <i class="fa fa-filter" title="There are active filters"></i>
                    <a href="<?= $mediaopt->getresetparams() ?>&<?= $workspace->mediadisplay() ?>" class="button" title="remove filters">
                        <i class="fa fa-times-circle"></i>
                    </a>
                </span>
            <?php endif ?>
            <span class="display">
                <a href="<?= $mediaopt->getpathaddress() ?>&display=list" <?= $workspace->mediadisplay() === Wcms\Workspace::LIST ? 'class="selected"' : '' ?> title="list">
                    <i class="fa fa-th-list"></i>
                </a>
                <a href="<?= $mediaopt->getpathaddress() ?>&display=gallery"  <?= $workspace->mediadisplay() === Wcms\Workspace::GALLERY ? 'class="selected"' : '' ?> title="gallery">
                    <i class="fa fa-th-large"></i>
                </a>
            </span>
        </h2>

        <div class="scroll">


        <?php if($workspace->mediadisplay() === Wcms\Workspace::GALLERY) : ?>


            <!-- ___________________ GALLERY _________________________ -->


            <ul id="gallery">
                <?php foreach ($medialist as $media) : ?>

                <li title="<?= $media->size('hr') ?> | <?= $media->uid('name') ?> | <?= $media->permissions() ?>">
                    <div class="thumbnail">
                    <label for="media_<?= $media->filename() ?>">
                        <?php if($media->type() === 'image') : ?>
                            <img src="<?= $media->getabsolutepath() ?>" loading="lazy">
                        <?php elseif($media->type() === 'video' || $media->type() === 'sound') : ?>
                            <?= $media->getcode(true) ?>
                        <?php elseif($media->type() === 'font') : ?>
                            <span  style="<?= $media->getcode() ?>">Abc</span>
                        <?php else : ?>
                            <i class="fa fa-<?= $media->getsymbol() ?>"></i>
                        <?php endif ?>
                            
                    </label>
                    </div>
                    
                    <div class="meta">
                        <input type="checkbox" name="id[]" value="<?= $media->getlocalpath() ?>" form="mediaedit" id="media_<?= $media->filename() ?>">
                        <label for="media_<?= $media->filename() ?>"><?= $media->filename() ?></label>
                        <a href="<?= $media->getabsolutepath() ?>" target="_blank"><i class="fa fa-external-link"></i></a>
                        <code class="select-all"><?= $this->e($media->getcode()) ?></code>
                    </div>
                        
                </li>
                
                <?php endforeach ?>
            </ul>


        <?php else : ?>


            <!-- ___________________ L I S T _________________________ -->


            <table id="medialist">
                <thead class="sticky">
                    <tr>
                        <th id="checkall">x</th>
                        <th>
                            <a href="<?= $mediaopt->getsortbyaddress('filename') ?>">filename</a>
                            <?= $this->insert('macro_tablesort', ['opt' => $mediaopt, 'th' => 'filename']) ?>
                        </th>
                        <th>
                            <a href="<?= $mediaopt->getsortbyaddress('extension') ?>">ext</a>
                            <?= $this->insert('macro_tablesort', ['opt' => $mediaopt, 'th' => 'extension']) ?>
                        </th>
                        <th>
                            <a href="<?= $mediaopt->getsortbyaddress('type') ?>">type</a>
                            <?= $this->insert('macro_tablesort', ['opt' => $mediaopt, 'th' => 'type']) ?>
                        </th>
                        <th>
                            <a href="<?= $mediaopt->getsortbyaddress('size') ?>">size</a>
                            <?= $this->insert('macro_tablesort', ['opt' => $mediaopt, 'th' => 'size']) ?>
                        </th>
                        <th>
                            <a href="<?= $mediaopt->getsortbyaddress('date') ?>">date</a>
                            <?= $this->insert('macro_tablesort', ['opt' => $mediaopt, 'th' => 'date']) ?>
                        </th>
                        <?php if ($user->isadmin()) : ?>
                            <th>user</th>
                            <th>perms</th>
                        <?php endif ?>
                        <th>s</th>
                        <th>code</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($medialist as $media) : ?>
                        <tr>
                        <td><input type="checkbox" name="id[]" value="<?= $media->getlocalpath() ?>" form="mediaedit" id="media_<?= $media->filename() ?>"></td>
                        <td class="filename">
                            <?php if ($user->issupereditor()) : ?>
                                <details>
                                    <summary>
                                        <i class="fa fa-pencil"></i>
                                    </summary>
                                    <form action="<?= $this->url('mediarename') ?>" method="post">
                                        <input type="hidden" name="route" value="<?= $mediaopt->getpathaddress() ?>">
                                        <input type="hidden" name="dir" value="<?= $media->dir() ?>">
                                        <input type="hidden" name="oldfilename" value="<?= $media->filename() ?>">
                                        <input type="text" name="newfilename" value="<?= $media->filename() ?>" id="newid-<?= $media->filename() ?>" maxlength="<?= Wcms\Model::MAX_ID_LENGTH ?>" minlength="1" required>
                                        <input type="submit" value="rename">
                                    </form>
                                </details>
                                <label for="media_<?= $media->filename() ?>">
                                    <?= $media->filename() ?>
                                    <?php if (key_exists($media->filename(), $posterlist)) : ?>
                                        <?= $this->insert('macro_poster', ['media' => $media, 'posterlist' => $posterlist]) ?>
                                    <?php endif ?>
                                </label>
                            <?php else : ?>
                                <span>
                                    <?= $media->filename() ?>
                                    <?php if (key_exists($media->filename(), $posterlist)) : ?>
                                        <?= $this->insert('macro_poster', ['media' => $media, 'posterlist' => $posterlist]) ?>
                                    <?php endif ?>
                                </span>
                            <?php endif ?>
                        </td>    
                        <td><?= $media->extension() ?></td>
                        <td class="nowrap">
                            <a href="<?= $media->getabsolutepath() ?>" target="_blank">
                                <?php if($media->type() === 'image') : ?>
                                    <span class="thumbnail">
                                        <i class="fa fa-<?= $media->getsymbol() ?>"></i>
                                        <img src="<?= $media->getabsolutepath() ?>" class="lightbox" loading="lazy">
                                    </span>
                                <?php elseif ($media->type() === 'font' && $mediaopt->isfontdir()) : ?>
                                    <span class="thumbnail">
                                        <i class="fa fa-<?= $media->getsymbol() ?>"></i>
                                        <p class="lightbox" style="<?= $media->getcode() ?>">Zut ! Je crois que le chien Sambuca préfère le whisky revigorant au doux porto.</p>
                                    </span>
                                <?php else : ?>
                                    <i class="fa fa-<?= $media->getsymbol() ?>"></i>
                                <?php endif ?>
                            </a>
                        </td>
                        <td class="nowrap" title="<?= $media->size('binary') ?> octets"><?= $media->size('hr') ?></td>
                        <td class="nowrap" title="<?= $media->date('dmy') ?> <?= $media->date('ptime') ?>"><?= $media->date('hrdi') ?></td>

                        <?php if ($user->isadmin()) : ?>
                            <td><?= $media->uid('name') ?></td>
                            <td><code><?= $media->permissions() ?></code></td>
                        <?php endif ?>
                        <td>
                            <a
                                href="<?= $this->url('home', [], '?search=' . $media->getlocalpath() . '&id=1&title=1&description=1&content=1&other=1&case=1&submit=reset') ?>"
                                title="search if this media is used in your pages"
                            >
                                <i class="fa fa-search"></i>
                            </a>
                        </td>
                        <td>
                            <code class="select-all"><?= $this->e($media->getcode()) ?></code>
                        </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>        
            </table>


        <?php endif ?>


        </div>
    </section>

</main>

<?php if(!Wcms\Config::disablejavascript()) : ?>
    <script type="module" src="<?= Wcms\Model::jspath() ?>media.bundle.js"></script>
<?php endif ?>

<?php $this->stop('page') ?>
