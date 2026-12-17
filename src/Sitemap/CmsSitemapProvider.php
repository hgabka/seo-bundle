<?php

namespace Hgabka\SeoBundle\Sitemap;

use Doctrine\ORM\EntityManagerInterface;
use Hgabka\NodeBundle\Entity\AbstractFolderPage;
use Hgabka\NodeBundle\Entity\NodeTranslation;
use Hgabka\NodeBundle\Entity\Pages\LinkPage;
use Hgabka\NodeBundle\Helper\NodeManager;
use Hgabka\NodeBundle\Repository\NodeTranslationRepository;
use Hgabka\UtilsBundle\Helper\Security\Acl\Permission\PermissionMap;
use LogicException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * The published pages of the node tree (folders and link pages have no page of their own).
 */
final readonly class CmsSitemapProvider implements SitemapProviderInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private NodeManager $nodeManager,
        private ?AuthorizationCheckerInterface $authorizationChecker = null,
    ) {
    }

    public function getName(): string
    {
        return 'pages';
    }

    public function getUrls(): iterable
    {
        $repository = $this->em->getRepository(NodeTranslation::class);
        if (!$repository instanceof NodeTranslationRepository) {
            throw new LogicException('The sitemap of the pages needs the NodeTranslationRepository.');
        }
        $translations = $repository->getOnlineNodeTranslationsQueryBuilder()->getQuery()->getResult();

        $pages = [];
        foreach ($translations as $translation) {
            $node = $translation->getNode();
            $class = $node?->getRefEntityName();
            if (null === $class || is_a($class, AbstractFolderPage::class, true) || is_a($class, LinkPage::class, true)) {
                continue;
            }
            // a restricted page does not open for a search engine
            if (false === $this->authorizationChecker?->isGranted(PermissionMap::PERMISSION_VIEW, $node)) {
                continue;
            }

            $url = $this->nodeManager->getUrlByNodeTranslation($translation);
            if ('' === $url) {
                continue;
            }

            $pages[$node->getId()]['urls'][$translation->getLang()] = $url;
            $updated = $translation->getUpdated();
            if (null !== $updated) {
                $pages[$node->getId()]['updated'][$translation->getLang()] = $updated;
            }
        }

        // the query has no order: the file has to be the same on every request
        usort($pages, static fn (array $a, array $b): int => min($a['urls']) <=> min($b['urls']));

        foreach ($pages as $page) {
            yield new SitemapUrl($page['urls'], $page['updated'] ?? null);
        }
    }
}
