<?php

namespace Hgabka\SeoBundle\Admin\Menu;

use Hgabka\SeoBundle\Admin\RobotsAdmin;
use Hgabka\SeoBundle\Admin\SeoAdmin;
use InvalidArgumentException;
use Sonata\AdminBundle\Event\ConfigureMenuEvent;

readonly class AdminMenuListener
{
    /**
     * AdminMenuListener constructor.
     */
    public function __construct(protected SeoAdmin $seoAdmin, protected RobotsAdmin $robotsAdmin)
    {
    }

    /**
     * @throws InvalidArgumentException
     */
    public function addMenuItems(ConfigureMenuEvent $event): void
    {
        $menu = $event->getMenu();
        $group = $menu->getChild('hg_seo.group');

        if ($group) {
            foreach ($group->getChildren() as $key => $child) {
                $group->removeChild($key);
            }
            if ($this->seoAdmin->hasAccess('create')) {
                $url = $this->seoAdmin->generateMenuUrl('create');

                $group->addChild('hg_seo.admin.label.seo', [
                    'label' => 'hg_seo.admin.label.seo',
                    'route' => $url['route'],
                ])
                                      ->setExtra('icon', '<i class="fa fa-google"></i>')
                ;
            }
            if ($this->robotsAdmin->hasAccess('create')) {
                $url = $this->robotsAdmin->generateMenuUrl('create');

                $group->addChild('hg_seo.admin.label.robots', [
                    'label' => 'hg_seo.admin.label.robots',
                    'route' => $url['route'],
                ])
                                      ->setExtra('icon', '<i class="fa fa-android"></i>')
                ;
            }
        }
    }
}
