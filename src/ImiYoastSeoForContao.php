<?php

declare(strict_types=1);

namespace Imi\YoastSeoForContao;

use Contao\ArticleModel;
use Contao\DataContainer;
use Contao\PageModel;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class ImiYoastSeoForContao extends Bundle
{
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }

    /**
     * {@inheritdoc}
     */
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
    }

    public function loadDataKeywordAttribute($varValue, DataContainer $dc)
    {
        $GLOBALS['TL_MOOTOOLS'][] = '<script>window.yoastKeyword = '.json_encode($this->getPageKeyword($dc)).';</script>';

        return $varValue;
    }

    /**
     * Returns the keyword of the page the content element belongs to.
     *
     * Only content elements inside articles (ptable tl_article, or an empty ptable
     * for legacy records in Contao 4) belong to a page. Elements in other parent
     * tables such as tl_news or tl_calendar_events have no page keyword, because
     * their pid refers to a record of that table and not to an article.
     */
    private function getPageKeyword(DataContainer $dc): string
    {
        // Contao 5 provides getCurrentRecord(), $activeRecord is only kept for BC there
        $record = method_exists($dc, 'getCurrentRecord') ? $dc->getCurrentRecord() : $dc->activeRecord;

        if (null === $record) {
            return '';
        }

        $record = (object) (\is_array($record) ? $record : ['ptable' => $record->ptable ?? '', 'pid' => $record->pid ?? 0]);

        $ptable = (string) ($record->ptable ?? '');

        if ('' !== $ptable && 'tl_article' !== $ptable) {
            return '';
        }

        $objArticle = ArticleModel::findByPk($record->pid);

        if (null === $objArticle) {
            return '';
        }

        $objPage = PageModel::findByPk($objArticle->pid);

        return null !== $objPage ? (string) $objPage->keyword : '';
    }
}
