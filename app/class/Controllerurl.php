<?php

namespace Wcms;

use AltoRouter;
use LogicException;
use RuntimeException;
use Wcms\Exception\Filesystemexception\Notfoundexception;

class Controllerurl extends Controller
{
    protected Serviceurlchecker $urlmanager;


    public function __construct(AltoRouter $router)
    {
        parent::__construct($router);

        if ($this->user->isvisitor()) {
            $this->showtemplate('connect', ['route' => 'url']);
        }
        if (!$this->user->issupereditor()) {
            $this->showtemplate('forbidden', [], 403);
        }
        $this->urlmanager = new Serviceurlchecker();
    }

    public function desktop(): void
    {
        $sortby = $_GET['sortby'] ?? 'timestamp';
        $order = intval($_GET['order'] ?? 1);
        $response = !empty($_GET['response']) ? intval($_GET['response']) : null;
        $page = !empty($_GET['page']) && Model::idcheck($_GET['page']) ? $_GET['page'] : null;
        $urls = $this->urlmanager->list($sortby, $order, $response, $page);
        $urls = array_reverse($urls);
        $this->showtemplate('url', [
            'urls' => $urls,
            'sortby' => $sortby,
            'order' => $order,
            'response' => $response,
            'page' => $page,
            'reverseorder' => $order * -1,
            'total' => count($urls),
            'isfiltered' => $response !== null || $page !== null,
            'pages' => $this->urlmanager->pages(),
        ]);
    }

    public function edit(): never
    {
        $ids = $_POST['id'] ?? [];

        if (empty($ids)) {
            $this->sendflashmessage('no selected URL', self::FLASH_WARNING);
            $this->routedirect('url', [], $_POST['filters']);
        }

        switch ($_POST['action']) {
            case 'recheck':
                $this->recheck($ids);
                break;

            case 'override':
                $this->override($ids);
                break;

            default:
                throw new LogicException('unused urledit POST action value');
        }
        $this->routedirect('url', [], $_POST['filters']);
    }

    /**
     * @param string[] $ids                 selected URL IDs
     */
    protected function recheck(array $ids): void
    {
        if (!isset($_POST['timeout'])) {
            throw new LogicException('POST timeout value is not set');
        }

        $timeout = intval($_POST['timeout']);

        if ($timeout < 1 || $timeout > 20) {
            $this->sendflashmessage('invalid timeout', self::FLASH_WARNING);
            $this->routedirect('url');
        }

        $this->urlmanager->timeout = $timeout;

        foreach ($ids as $id) {
            if (!$this->urlmanager->iscached($id)) {
                continue;
            }
            $this->urlmanager->addtoqueue($id);
        }
        try {
            $count = $this->urlmanager->processqueue();
            $this->urlmanager->savecache();
            $this->sendflashmessage("$count URL(s) were processed", self::FLASH_SUCCESS);
        } catch (RuntimeException $e) {
            Logger::errorex($e);
            $this->sendflashmessage('an error occured: ' . $e->getMessage(), self::FLASH_ERROR);
        }
    }

    /**
     * @param string[] $ids                 selected URL IDs
     */
    protected function override(array $ids): void
    {
        if (!isset($_POST['accepted'])) {
            $this->sendflashmessage('nothing to override', self::FLASH_WARNING);
            $this->routedirect('url');
        }

        $accepted = boolval($_POST['accepted']);

        try {
            foreach ($ids as $id) {
                $this->urlmanager->override($id, $accepted, $this->user->id());
            }
            $this->urlmanager->savecache();
            $count = count($ids);
            $this->sendflashmessage("$count URL(s) were overwritten", self::FLASH_SUCCESS);
        } catch (RuntimeException $e) {
            Logger::errorex($e);
            $this->sendflashmessage('an error occured: ' . $e->getMessage(), self::FLASH_ERROR);
        }
    }

    public function flushurlcache(): never
    {
        if (!$this->user->isadmin()) {
            $this->showtemplate('forbidden', [], 403);
        }
        try {
            Fs::deletefile(Model::URLS_FILE);
            $this->sendflashmessage('URL cache successfully deleted', self::FLASH_SUCCESS);
            $user = $this->user->id();
            Logger::info("URL cache successfully deleted by user '$user'");
        } catch (Notfoundexception $e) {
            $this->sendflashmessage('URL cache is already deleted ' . $e->getMessage(), self::FLASH_WARNING);
        } catch (RuntimeException $e) {
            $msg = 'Error while trying to flush page render cache:' . $e->getMessage();
            $this->sendflashmessage($msg, self::FLASH_ERROR);
            Logger::error($msg);
        }
        $this->routedirect('url');
    }

    /**
     * Remove unused URLs from cache
     */
    public function cleanurlcache(): never
    {
        if (!$this->user->issupereditor()) {
            $this->showtemplate('forbidden', [], 403);
        }
        try {
            $urlchecker = new Serviceurlchecker(0);
            $removed = $urlchecker->cleancache($this->pagemanager);
            $urlchecker->savecache();
            $this->sendflashmessage("$removed unused url(s) where removed from cache.", self::FLASH_SUCCESS);
        } catch (RuntimeException $e) {
            $this->sendflashmessage($e, self::FLASH_ERROR);
            Logger::errorex($e);
        }
        $this->routedirect('url');
    }
}
