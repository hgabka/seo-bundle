<?php

namespace Hgabka\SeoBundle\Controller;

use Doctrine\Persistence\ManagerRegistry;
use Hgabka\SeoBundle\Entity\Robots;
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RobotsController extends AbstractController
{
    /**
     * @throws InvalidArgumentException
     */
    #[Route(
        '/robots.txt',
        name: 'HgabkaSeoBundle_robots',
        defaults: ['_format' => 'txt']
    )]
    public function indexAction(Request $request, ManagerRegistry $doctrine): Response
    {
        $entity = $doctrine->getRepository(Robots::class)->findOneBy([]);
        $default = $this->getParameter('robots_default');
        $robots = is_string($default) ? $default : '';

        if ($entity && $entity->getRobotsTxt()) {
            $robots = $entity->getRobotsTxt();
        } else {
            $file = $request->getBasePath() . 'robots.txt';
            if (file_exists($file)) {
                $robots = file_get_contents($file) ?: $robots;
            }
        }

        return new Response($robots, Response::HTTP_OK, ['Content-type' => 'text/plain']);
    }
}
