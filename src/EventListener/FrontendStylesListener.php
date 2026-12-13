<?php

namespace Pbdkn\ContaoBesslichschmuck\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\PageModel;

#[AsHook('generatePage')]
final class FrontendStylesListener
{
    public function __invoke(PageModel $page): void
    {
        $GLOBALS['TL_CSS']['besslichschmuck-gallery'] = 'bundles/contaobesslichschmuck/css/festyle.css';

        if ($page->alias !== 'start') {
            return;
        }

        $gallery = PageModel::findPublishedByIdOrAlias('anhaenger')?->current();
        if ($gallery === null || (int) $gallery->id === (int) $page->id) {
            return;
        }

        $url = json_encode($gallery->getFrontendUrl(), JSON_HEX_TAG | JSON_THROW_ON_ERROR);
        $GLOBALS['TL_HEAD']['besslichschmuck-mobile-start'] =
            '<script>if (matchMedia("(max-width: 767.98px)").matches) location.replace(' . $url . ');</script>';
    }
}
