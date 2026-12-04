<?php

use Wcms\Config;

 $this->layout('layout_back', ['title' => 'home', 'favicon' => '', 'theme' => $theme, 'stylesheets' => [
    Wcms\Model::jspath() . 'home.bundle.css',
    $css . 'back.css',
    $css . 'tagify.css',
    $css . 'home.css',
    Wcms\Model::jspath() . 'map.bundle.css',
    $css . 'tagcolors.css',
]]) ?>




<?php $this->start('page') ?>



<?php $this->insert('backtopbar', ['user' => $user, 'tab' => 'home', 'pagelist' => $pagelist]) ?>

<?php if ($user->iseditor()) : ?>



<?php
    $optlist = $optlist ?? null;
    $this->insert('homemenu', [
        'user' => $user,
        'opt' => $opt,
        'optlist' => $optlist,
        'optmap' => $optmap,
        'optrandom' => $optrandom,
        'pagelist' => $pagelist,
        'faviconlist' => $faviconlist,
        'thumbnaillist' => $thumbnaillist,
        'editorlist' => $editorlist,
        'colors' => $colors,
        'queryaddress' => $queryaddress,
        'matchedbookmarks' => $matchedbookmarks,
        'editablebookmarks' => $editablebookmarks,
        'urlchecker' => $urlchecker,
    ]);
?>



<main class="home">

    <?php $this->insert('homebookmark', ['publicbookmarks' => $publicbookmarks, 'personalbookmarks' => $personalbookmarks, 'queryaddress' => $queryaddress, 'display' => $display, 'workspace' => $workspace]) ?>

    <?php $this->insert('homeopt', ['opt' => $opt, 'user' => $user, 'display' => $display, 'workspace' => $workspace]) ?>

    <section class="pages">

        <h2>
            Pages (<?= count($pagelistopt) ?>)
            <?php if($opt->isfiltered()) : ?>
                <span class="badge filter">
                    <i class="fa fa-filter" title="There are active filters"></i>
                    <a href="?submit=reset&display=<?= $display ?>" class="button" title="remove filters">
                        <i class="fa fa-times-circle"></i>
                    </a>
                </span>
            <?php endif ?>
            <span class="display">
                <?php if(!Wcms\Config::disablejavascript()) : ?>
                    <a href="?display=list" <?= $display === 'list' ? 'class="selected"' : '' ?> title="list"><i class="fa fa-th-list"></i></a>
                    <a href="?display=graph"  <?= $display === 'graph' ? 'class="selected"' : '' ?> title="graph"><i class="fa fa-sitemap"></i></a>
                    <a href="?display=map" <?= $display === 'map' ? 'class="selected"' : '' ?> title="map"><i class="fa fa-globe"></i></a>
                <?php endif ?>
            </span>
        </h2>

        <?php if($display === 'graph') : ?>

            <!-- ___________________ G R A P H _________________________ -->

            <div id="searchbar">
                <form action="" method="get">
                    <input type="hidden" name="display" value="graph">
                    <input type="hidden" name="showorphans" value="0">
                    <input type="checkbox" name="showorphans" value="1" id="showorphans" <?= $graph->showorphans() ? 'checked' : '' ?>>
                    <label for="showorphans">show orphans pages</label>
                    <input type="hidden" name="showredirection" value="0">
                    <input type="checkbox" name="showredirection" value="1" id="showredirection" <?= $graph->showredirection() ? 'checked' : '' ?>>
                    <label for="showredirection">show redirections</label>
                    <input type="hidden" name="showexternallinks" value="0">
                    <input type="checkbox" name="showexternallinks" value="1" id="showexternallinks" <?= $graph->showexternallinks() ? 'checked' : '' ?>>
                    <label for="showexternallinks">show external links</label>
                    <select name="layout" id="layout">
                        <?= options(Wcms\Graph::LAYOUTS, $graph->layout()) ?>
                    </select>
                    <label for="layout">graph layout</label>
                    <input type="submit" value="update">
                </form>
            </div>

            <div id="graph"></div>

            <script>
                var data = <?= $json ?>;
            </script>

            <script type="module" src="<?= Wcms\Model::jspath() ?>graph.bundle.js" defer></script>

        <?php elseif ($display === 'map') : ?>
                    
            
            <!-- ___________________ M A P _________________________ -->

            <div id="map">

                <p><?= $mapcounter ?> pages have geo datas set.</p>

                <div id="geomap"></div>

                <script>
                    var pages = <?= $json ?>;
                </script>

                <script type="module" src="<?= Wcms\Model::jspath() ?>map.bundle.js" async></script>

            </div>
            
        <?php else : ?>

            <!-- ___________________ D E E P _________________________ -->

            <div id="searchbar">
                <form action="<?= $this->url('home') ?>" method="get">
                    <details  class="dropdown">
                        <summary>
                            <i class="fa fa-cog"></i>
                        </summary>
                        <div class="dropdown-content">
                            <div class="dropdown-section">
                                <h3>fields</h3>
                                <p class="field">
                                    <label for="searchid">id</label>
                                    <input type="checkbox" name="id" id="searchid" value="1" <?= $search->id ? 'checked' : '' ?>>
                                </p>
                                <p class="field">
                                    <label for="searchtitle">title</label>
                                    <input type="checkbox" name="title" id="searchtitle" value="1" <?= $search->title ? 'checked' : '' ?>>
                                </p>
                                <p class="field">
                                    <label for="searchdescription">description</label>
                                    <input type="checkbox" name="description" id="searchdescription" value="1"  <?= $search->description ? 'checked' : '' ?>>
                                </p>
                                <p class="field">
                                    <label for="searchcontent">content</label>
                                    <input type="checkbox" name="content" id="searchcontent" value="1"  <?= $search->content ? 'checked' : '' ?>>
                                </p>
                                <p class="field">
                                    <label for="searchother">BODY / CSS / Javascript</label>
                                    <input type="checkbox" name="other" id="searchother" value="1"  <?= $search->other ? 'checked' : '' ?>>
                                </p>
                            </div>
                            <div class="dropdown-section">
                                <h3>search options</h3>
                                <p class="field">
                                    <label for="searchcase">case sensitive</label>
                                    <input type="checkbox" name="casesensitive" id="searchcase" value="1"  <?= $search->casesensitive ? 'checked' : '' ?>>
                                </p>
                            </div>
                        </div>
                    </details>
                    <input type="search" name="query" value="<?= $search->query ?>" id="searchquery" placeholder="search" <?= $search->isactive() ? 'autofocus' : '' ?>>
                    <button type="submit" value="search">
                        <i class="fa fa-search"></i>
                        <span class="text">search</span>
                    </button>
                    <?php if($search->isactive()) : ?>
                        <a href="?" class="button">
                            <i class="fa fa-times-circle"></i>
                        </a>
                    <?php endif ?>
                </form>
            </div>


            <!-- ___________________ T A B L E _______________________ -->


            <div class="scroll">
                <table id="home2table">
                    <thead class="sticky">
                        <tr>
                            <?php if($user->issupereditor()) : ?><th id="checkall">x</th> <?php endif ?>
                            <?php if($columns['favicon']) : ?>
                                <th class="favicon">
                                    <a href="<?= $opt->sortbyorder('favicon') ?>">favicon</a>
                                    <?= $this->insert('macro_tablesort', ['opt' => $opt, 'th' => 'favicon']) ?>
                                </th>
                            <?php endif ?>
                            <th class="id">
                                <a href="<?= $opt->sortbyorder('id') ?>">id</a>
                                <?= $this->insert('macro_tablesort', ['opt' => $opt, 'th' => 'id']) ?>
                            </th>
                            <th class="edit"></th>
                            <th class="read"></th>
                            <th class="delete" title="delete page"></th>
                            <?php if ($columns['download']) : ?>
                                <th class="download" title="download page as json"></th>
                            <?php endif ?>
                            <?php if ($columns['tag']) : ?>
                                <th class="tag">
                                    <a href="<?= $opt->sortbyorder('tag') ?>">tag</a>
                                    <?= $this->insert('macro_tablesort', ['opt' => $opt, 'th' => 'tag']) ?>
                                </th>
                            <?php endif ?>
                            <?php if ($columns['title']) : ?>
                                <th class="title">
                                    <a href="<?= $opt->sortbyorder('title') ?>">title</a>
                                    <?= $this->insert('macro_tablesort', ['opt' => $opt, 'th' => 'title']) ?>
                                </th>
                            <?php endif ?>
                            <?php if ($columns['description']) : ?>
                                <th class="description">description</th>
                            <?php endif ?>
                            <?php if ($columns['linkto']) : ?>
                                <th class="linkto">
                                    <a href="<?= $opt->sortbyorder('linkto') ?>">internal links</a>
                                    <?= $this->insert('macro_tablesort', ['opt' => $opt, 'th' => 'linkto']) ?>                                    
                                </th>
                            <?php endif ?>                                   
                            <?php if ($columns['externallinks']) : ?>
                                <th class="externallinks">
                                    <a href="<?= $opt->sortbyorder('externallinks') ?>">external links</a>
                                    <?= $this->insert('macro_tablesort', ['opt' => $opt, 'th' => 'externallinks' ]) ?>
                                </th>
                            <?php endif ?>
                            <?php if ($columns['geolocalisation']) : ?>
                                <th class="geo">geo</th>                                
                            <?php endif ?>
                            <?php if ($columns['datemodif']) : ?>
                                <th class="datemodif">
                                    <a href="<?= $opt->sortbyorder('datemodif') ?>">last modification</a>
                                    <?= $this->insert('macro_tablesort', ['opt' => $opt, 'th' => 'datemodif']) ?>
                                </th>
                            <?php endif ?>
                            <?php if ($columns['datecomment']) : ?>
                                <th class="datecomment">
                                    <a href="<?= $opt->sortbyorder('datecomment') ?>">last comment</a>
                                    <?= $this->insert('macro_tablesort', ['opt' => $opt, 'th' => 'datecomment']) ?>
                                </th>
                            <?php endif ?>
                            <?php if ($columns['datecreation']) : ?>
                                <th class="datecreation">
                                    <a href="<?= $opt->sortbyorder('datecreation') ?>">date of creation</a>
                                    <?= $this->insert('macro_tablesort', ['opt' => $opt, 'th' => 'datecreation']) ?>
                                </th>
                            <?php endif ?>
                            <?php if ($columns['date']) : ?>
                                <th class="date">
                                    <a href="<?= $opt->sortbyorder('date') ?>">date</a>
                                    <?= $this->insert('macro_tablesort', ['opt' => $opt, 'th' => 'date']) ?>
                                </th>
                            <?php endif ?>
                            <?php if ($columns['secure']) : ?>
                                <th class="secure">
                                    <a href="<?= $opt->sortbyorder('secure') ?>">privacy</a>
                                    <?= $this->insert('macro_tablesort', ['opt' => $opt, 'th' => 'secure']) ?>
                                </th>
                            <?php endif ?>
                            <?php if ($columns['authors']) : ?>
                                <th class="authors">
                                    <a href="<?= $opt->sortbyorder('authors') ?>">authors</a>
                                    <?= $this->insert('macro_tablesort', ['opt' => $opt, 'th' => 'authors']) ?>
                                </th>
                            <?php endif ?>
                            <?php if ($columns['commentcount']) : ?>
                                <th class="commentcount">
                                    <a href="<?= $opt->sortbyorder('commentcount') ?>">comments</a>
                                    <?= $this->insert('macro_tablesort', ['opt' => $opt, 'th' => 'commentcount']) ?>
                                </th>
                            <?php endif ?>
                            <?php if ($columns['visitcount']) : ?>
                                <th class="visitcount">
                                    <a href="<?= $opt->sortbyorder('visitcount') ?>">visit</a>
                                    <?= $this->insert('macro_tablesort', ['opt' => $opt, 'th' => 'visitcount']) ?>
                                </th>
                            <?php endif ?>
                            <?php if ($columns['editcount']) : ?>
                                <th class="editcount">
                                    <a href="<?= $opt->sortbyorder('editcount') ?>">edit</a>
                                    <?= $this->insert('macro_tablesort', ['opt' => $opt, 'th' => 'editcount']) ?>
                                </th>
                            <?php endif ?>
                            <?php if ($columns['displaycount']) : ?>
                                <th class="displaycount">
                                    <a href="<?= $opt->sortbyorder('displaycount') ?>">display</a>
                                    <?= $this->insert('macro_tablesort', ['opt' => $opt, 'th' => 'displaycount']) ?>
                                </th>
                            <?php endif ?>
                            <?php if ($columns['version']) : ?>
                                <th class="displaycount">
                                    <a href="<?= $opt->sortbyorder('version') ?>">version</a>
                                    <?= $this->insert('macro_tablesort', ['opt' => $opt, 'th' => 'version']) ?>
                                </th>
                            <?php endif ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pagelistopt as $item) : ?>
                            <tr>
                                <?php if($user->issupereditor()) : ?>
                                    <td><input type="checkbox" name="pagesid[]" value="<?= $item->id() ?>" id="id_<?= $item->id() ?>" form="multi"></td>
                                <?php endif ?>
                                <?php if($columns['favicon']) : ?>
                                    <td class="favicon">
                                        <?php if(!empty($item->favicon())) : ?>
                                        <picture>
                                            <source srcset="<?= Wcms\Model::faviconpath() . $item->favicon() ?>" />
                                            <img alt="" title="<?= $item->favicon() ?>" >
                                        </picture>
                                        <?php endif ?>
                                    </td>
                                <?php endif ?>
                                <td class="id">
                                    <label title="<?= $this->e($item->title()) ?>" for="id_<?= $item->id() ?>">
                                        <?= $item->id() ?>
                                    </label>
                                    <?php if (Config::homepage() === Config::HOMEPAGE_REDIRECT && $item->id() === Config::homeredirect()) : ?>
                                        <i class="fa fa-home" title="this page is set as homepage"></i>
                                    <?php endif ?>
                                    <?php if (key_exists($item->id(), $userurls)) : ?>
                                        <?php foreach ($userurls[$item->id()] as $u) : ?>
                                            <i class="fa fa-user" title="this page is set as URL for user '<?= $u->id() ?>'"></i>
                                        <?php endforeach ?>
                                    <?php endif ?>
                                    <?php if (!empty(Config::helpbutton()) && Config::helpbutton() === $item->id()) : ?>
                                        <i class="fa fa-question-circle" title="connexion help button leads to this page"></i>
                                    <?php endif ?>
                                    <?php if (in_array($item->id(), Config::templates())) : ?>
                                        <i class="fa fa-paint-brush" title="this page is part of suggested templates"></i>
                                    <?php endif ?>
                                    <?php if(!empty($item->sleep())) : ?>
                                        <i class="fa fa-hourglass" title="This page have a sleep timer set to <?= $item->sleep() ?>s"></i>
                                    <?php endif ?>
                                    <?php if (!empty($item->redirection())) : ?>
                                        <a
                                            href="<?= \Wcms\Model::idcheck($item->redirection()) ? $this->upage('pageread', $item->redirection()) : getfirsturl($item->redirection()) ?>"
                                            title="This page redirect to '<?= $item->redirection() ?>'<?= $item->refresh() !== 0 ? ' after ' . $item->refresh() . 's' : '' ?>"
                                            class="redirection"
                                        >
                                            <i class="fa fa-share"></i>
                                            <span class="target"><?= \Wcms\Model::idcheck($item->redirection()) ? $item->redirection() : ltrim(substr($item->redirection(), 6), "\/") ?></span>
                                            <?php if($item->refresh() !== 0) : ?>
                                                <span class="refresh">
                                                    <i class="fa fa-hourglass"></i>
                                                    <?= $item->refresh() ?>s
                                                </span>
                                            <?php endif ?>
                                            <?php if(\Wcms\Model::idcheck($item->redirection()) && !in_array($item->redirection(), $pagelist)) : ?>
                                                <i class="fa fa-warning" title="This page redirect to unexisting page"></i>
                                            <?php endif ?>
                                        </a>
                                    <?php endif ?>
                                    <?php if(!empty($item->errors())) : ?>
                                        <span class="errorcount" title="Render errors:&#013;&#013;<?= implode('&#013;', $item->errors()) ?>">
                                            <i class="fa fa-bug"></i>
                                            <?= count($item->errors()) ?>
                                        </span>
                                    <?php endif ?>
                                </td>
                                <td class="edit">
                                    <?php if($this->caneditpage($item)) : ?>
                                        <a href="<?= $this->upage('pageedit', $item->id()) ?>" class="button">
                                            <i class="fa fa-pencil"></i>
                                        </a>
                                    <?php endif ?>
                                </td>
                                <td class="read">
                                    <a href="<?= $this->upage('pageread', $item->id()) ?>" class="button">
                                        <i class="fa fa-eye"></i>
                                    </a>
                                </td>
                                <td class="delete">
                                    <?php if($this->candeletepage($item)) : ?>
                                        <a href="<?= $this->upage('pagedelete', $item->id()) ?>?route=home" class="button">
                                            <i class="fa fa-trash"></i>
                                        </a>
                                    <?php endif ?>
                                </td>
                                <?php if ($columns['download']) : ?>
                                    <td class="download">
                                        <?php if ($this->caneditpage($item)) : ?>
                                            <a href="<?= $this->upage('pagedownload', $item->id()) ?>" class="button" download>
                                                <i class="fa fa-download"></i>
                                            </a>
                                        <?php endif ?>
                                    </td>
                                <?php endif ?>
                                <?php if ($columns['tag']) : ?>
                                    <td class="tag"><?= $opt->taglinks($item->tag('array')) ?></td>
                                <?php endif ?>
                                <?php if ($columns['title']) : ?>
                                    <td class="title" title="<?= $this->e($item->title()) ?>"><label for="id_<?= $item->id() ?>"><?= $this->e($item->title()) ?></label></td>
                                <?php endif ?>
                                <?php if ($columns['description']) : ?>
                                    <td class="description" title="<?= $this->e($item->description()) ?>"><?= $this->e($item->description('short')) ?></td>
                                <?php endif ?>
                                <?php if ($columns['linkto']) : ?>
                                    <td class="linkto">
                                        <?php if (($linktocount = count($item->linkto())) > ($hiddencolumncount - 5 )) : ?>
                                            <span class="counter" title="<?= implode("\n", $item->linkto()) ?>">
                                                <?= $linktocount ?>
                                            </span>
                                        <?php else : ?>
                                            <?= $opt->linktolink($item->linkto('array')) ?>
                                        <?php endif ?>
                                    </td>
                                <?php endif ?>
                                <?php if ($columns['externallinks']) : ?>
                                    <td class="externallinks">
                                        <span title="<?= $item->externallinkstitle() ?>">
                                            <?= $item->externallinks('sort') ?>
                                            <?php if (Config::urlchecker() && !empty($deadlinks = $item->deadlinkcount())) : ?>
                                                <span class="deadlinkcount"><?= $deadlinks ?></span>
                                            <?php endif ?>
                                            <?php if (Config::urlchecker() && !empty($uncheckedlinkcount = $item->uncheckedlinkcount())) : ?>
                                                <span class="uncheckedlinkcount"><?= $uncheckedlinkcount ?></span>
                                            <?php endif ?>
                                        </span>
                                        <?php if (Config::urlchecker() && !empty($item->externallinks('sort'))) : ?>
                                            <a class="button" href="<?= $this->url('url', [], '?page=' . $item->id() ) ?>">
                                                <i class="fa fa-link"></i>
                                            </a>
                                        <?php endif ?>
                                    </td>
                                <?php endif ?>
                                <?php if ($columns['geolocalisation']) : ?>
                                    <td class="geo" title="This page is geolocated: <?= $item->latitude() ?> <?= $item->longitude() ?>">
                                        <a href="?<?= $opt->getfilteraddress(['geo' => 1]) ?>">
                                            <?= $item->isgeo() ? '<i class="fa fa-globe"></i>' : '' ?>
                                        </a>
                                    </td>
                                <?php endif ?>
                                <?php if ($columns['datemodif']) : ?>
                                    <td class="datemodif" title="<?= $this->datemedium($item->datemodif()) ?>">
                                        <?= $item->datemodif('hrdi') ?>
                                    </td>
                                <?php endif ?>
                                <?php if ($columns['datecomment']) : ?>
                                    <td
                                        class="datecomment"
                                        <?= $item->datecomment() !== null ? 'title="' . $this->datemedium($item->datecomment()) . '"' : '' ?>">
                                        <?= $item->datecomment('hrdi') ?>
                                    </td>
                                <?php endif ?>
                                <?php if ($columns['datecreation']) : ?>
                                    <td class="datecreation" title="<?= $this->datemedium($item->datecreation()) ?>">
                                        <?= $item->datecreation('hrdi') ?>
                                    </td>
                                <?php endif ?>
                                <?php if ($columns['date']) : ?>
                                    <td class="date" title="<?= $this->datemedium($item->date()) ?>">
                                        <?= $this->dateshort($item->date()) ?>
                                    </td>
                                <?php endif ?>
                                <?php if ($columns['secure']) : ?>
                                    <td class="secure">
                                        <?= $opt->securelink($item->secure('int') , $item->secure('string')) ?>
                                        <?= !empty($item->password()) ? '<i class="fa fa-lock" title="This page is password protected"></i>' : '' ?>
                                        <?= $item->noindex() ? '<i class="fa fa-search-minus" title="this page cannot be indexed by search engines">' : '' ?>
                                    </td>
                                <?php endif ?>
                                <?php if ($columns['authors']) : ?>
                                    <td class="authors"><?= $opt->authorlinks($item->authors('array')) ?></td>
                                <?php endif ?>
                                <?php if ($columns['commentcount']) : ?>
                                    <td class="commentcount"><?= $item->commentcount() ?></td>
                                <?php endif ?>
                                <?php if ($columns['visitcount']) : ?>
                                    <td class="visitcount"><?= $item->visitcount() ?></td>
                                <?php endif ?>
                                <?php if ($columns['editcount']) : ?>
                                    <td class="editcount"><?= $item->editcount() ?></td>
                                <?php endif ?>
                                <?php if ($columns['displaycount']) : ?>
                                    <td class="displaycount"><?= $item->displaycount() ?></td>
                                <?php endif ?>
                                <?php if ($columns['version']) : ?>
                                    <td class="version"><?= $item->version() ?></td>                                
                                <?php endif ?>
                            </tr>

                        <?php endforeach ?>
                    </tbody>
                </table>
                <?php if ($opt->limit() !== 0 && count($pagelistopt) === $opt->limit()) : ?>
                    <div class="limit">
                        <a class="button" href="<?= $optl5->getaddress() ?>">+5</a>
                        <a class="button" href="<?= $optl1->getaddress() ?>">+1</a>
                        <a class="button" href="<?= $optlc->getaddress() ?>"><i class="fa fa-times-circle"></i></a>
                        <a class="button" href="<?= $optlm1->getaddress() ?>">-1</a>
                        <a class="button" href="<?= $optlm5->getaddress() ?>">-5</a>
                    </div>
                <?php endif ?>

            </div>

        <?php endif ?>


    </section>

</main>

<?php $this->insert('footer', ['footer' => $footer]) ?>


<?php if(!Wcms\Config::disablejavascript()) : ?>

    <script src="<?= Wcms\Model::jspath() ?>taglist.js"></script>
    <script type="module" src="<?= Wcms\Model::jspath() ?>home.bundle.js"></script>

<?php endif ?>


<?php endif ?>


<?php $this->stop() ?>
