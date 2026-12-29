<?php

namespace Hgabka\SeoBundle\Tests\Controller;

use Doctrine\ORM\EntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Hgabka\SeoBundle\Controller\RobotsAdminController;
use Hgabka\SeoBundle\Controller\SeoAdminController;
use Hgabka\SeoBundle\Entity\Robots;
use Hgabka\SeoBundle\Entity\Seo;
use Hgabka\SeoBundle\Repository\SeoRepository;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;
use Sonata\AdminBundle\Admin\AdminInterface;
use Sonata\AdminBundle\Controller\CRUDController;
use Sonata\AdminBundle\Templating\MutableTemplateRegistryInterface;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;
use UnitEnum;

/**
 * @coversNothing
 */
#[AllowMockObjectsWithoutExpectations]
class SingletonAdminControllersTest extends TestCase
{
    /** @var list<array{string, mixed}> */
    public static array $flashes = [];

    /** @var null|array{string, array<string, mixed>} */
    public static ?array $rendered = null;

    protected function setUp(): void
    {
        if (!class_exists(CRUDController::class) || !interface_exists(FormInterface::class)) {
            $this->markTestSkipped('The admin controllers need the Sonata admin bundle and the form component');
        }
        self::$flashes = [];
        self::$rendered = null;
    }

    public function testANewRobotsTxtGetsTheDefaultTextAndAnInfoMessage(): void
    {
        $response = $this->robotsController(null, $this->admin())->createAction(new Request());

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame([['sonata_flash_info', 'hg_seo.robots.warning']], self::$flashes);
        [$template, $params] = self::$rendered;
        $this->assertSame('edit.html.twig', $template);
        $this->assertSame('edit', $params['action']);
        $this->assertSame('1', $params['objectId']);
        $this->assertInstanceOf(Robots::class, $params['object']);
        $this->assertSame('User-agent: *', $params['object']->getRobotsTxt());
    }

    public function testAStoredRobotsTxtIsEditedWithoutAnInfoMessage(): void
    {
        $stored = new Robots()->setRobotsTxt('Disallow: /x');

        $this->robotsController($stored, $this->admin())->createAction(new Request());

        $this->assertSame([], self::$flashes);
        $this->assertSame($stored, self::$rendered[1]['object']);
        $this->assertSame('Disallow: /x', $stored->getRobotsTxt());
    }

    public function testAStoredRobotsTxtWithoutTextGetsTheDefaultText(): void
    {
        $stored = new Robots();

        $this->robotsController($stored, $this->admin())->createAction(new Request());

        $this->assertSame('User-agent: *', $stored->getRobotsTxt());
        $this->assertSame([], self::$flashes);
    }

    public function testANewGeneralSeoHasNoRefAndAnInfoMessage(): void
    {
        $this->seoController(null, $this->admin())->createAction(new Request());

        $this->assertSame([['sonata_flash_info', 'hg_seo.seo.warning']], self::$flashes);
        $seo = self::$rendered[1]['object'];
        $this->assertInstanceOf(Seo::class, $seo);
        $this->assertNull($seo->getRefId());
        $this->assertNull($seo->getRefEntityName());
    }

    public function testAStoredGeneralSeoIsEdited(): void
    {
        $stored = new Seo();

        $this->seoController($stored, $this->admin())->createAction(new Request());

        $this->assertSame([], self::$flashes);
        $this->assertSame($stored, self::$rendered[1]['object']);
    }

    public function testAValidSubmissionIsSavedAndRedirectsToTheEntity(): void
    {
        $stored = new Seo();

        $response = $this->seoController($stored, $this->admin($stored, valid: true, submitted: true))->createAction(new Request());

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertSame([['sonata_flash_success', 'flash_edit_success']], self::$flashes);
        $this->assertNull(self::$rendered);
    }

    public function testAnInvalidSubmissionShowsTheFormAgainWithAnError(): void
    {
        $stored = new Seo();

        $response = $this->seoController($stored, $this->admin($stored, valid: false, submitted: true))->createAction(new Request());

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame([['sonata_flash_error', 'flash_edit_error']], self::$flashes);
        $this->assertSame('edit.html.twig', self::$rendered[0]);
    }

    public function testAnAdminWithoutFormFieldsIsRefused(): void
    {
        $this->expectException(RuntimeException::class);

        $this->seoController(new Seo(), $this->admin(fields: []))->createAction(new Request());
    }

    public function testTheOtherActionsRedirect(): void
    {
        $controller = $this->robotsController(null, $this->admin());

        $this->assertSame('/admin/create', $controller->editAction(new Request())->headers->get('Location'));
        $this->assertSame('/admin/create', $controller->deleteAction(new Request())->headers->get('Location'));
        $this->assertSame('sonata_admin_dashboard', $controller->listAction(new Request())->headers->get('Location'));
    }

    /**
     * @param list<object> $fields
     */
    private function admin(?object $subjectToUpdate = null, array $fields = ['field'], bool $valid = true, bool $submitted = false): AdminInterface
    {
        $form = $this->createStub(FormInterface::class);
        $form->method('all')->willReturn($fields);
        $form->method('isSubmitted')->willReturn($submitted);
        $form->method('isValid')->willReturn($valid);
        $form->method('getData')->willReturnCallback(static fn (): ?object => $subjectToUpdate);
        $form->method('createView')->willReturn(new FormView());

        $registry = $this->createStub(MutableTemplateRegistryInterface::class);
        $registry->method('getTemplate')->willReturnCallback(static fn (string $key): string => $key . '.html.twig');

        $admin = $this->createStub(AdminInterface::class);
        $admin->method('getForm')->willReturn($form);
        $admin->method('getTemplateRegistry')->willReturn($registry);
        $admin->method('getNormalizedIdentifier')->willReturn('1');
        $admin->method('toString')->willReturn('the entity');
        $admin->method('supportsPreviewMode')->willReturn(false);
        $admin->method('update')->willReturnArgument(0);
        $admin->method('generateUrl')->willReturnCallback(static fn (string $name): string => '/admin/' . $name);
        $admin->method('generateObjectUrl')->willReturn('/admin/object');

        return $admin;
    }

    private function wire(CRUDController $controller, AdminInterface $admin, ManagerRegistry $doctrine): void
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id): string => $id);

        $container = new Container();
        $container->set('translator', $translator);
        $controller->setContainer($container);
        new ReflectionProperty(CRUDController::class, 'admin')->setValue($controller, $admin);
        $controller->setDoctrine($doctrine);
        $controller->setTranslator($translator);
    }

    private function robotsController(?Robots $stored, AdminInterface $admin): RobotsAdminController
    {
        $repository = $this->createStub(EntityRepository::class);
        $repository->method('findOneBy')->willReturn($stored);
        $doctrine = $this->createStub(ManagerRegistry::class);
        $doctrine->method('getRepository')->willReturn($repository);

        $controller = new class extends RobotsAdminController {
            use ControllerDoubles;
        };
        $this->wire($controller, $admin, $doctrine);

        return $controller;
    }

    private function seoController(?Seo $stored, AdminInterface $admin): SeoAdminController
    {
        $repository = $this->createStub(SeoRepository::class);
        $repository->method('findGeneral')->willReturn($stored);
        $doctrine = $this->createStub(ManagerRegistry::class);
        $doctrine->method('getRepository')->willReturn($repository);

        $controller = new class extends SeoAdminController {
            use ControllerDoubles;
        };
        $this->wire($controller, $admin, $doctrine);

        return $controller;
    }
}

/**
 * Takes the container dependent parts of the controller out.
 */
trait ControllerDoubles
{
    public function redirect(string $url, int $status = 302): RedirectResponse
    {
        return new RedirectResponse($url);
    }

    protected function preEdit(Request $request, object $object): ?Response
    {
        return null;
    }

    protected function addFlash(string $type, mixed $message): void
    {
        SingletonAdminControllersTest::$flashes[] = [$type, $message];
    }

    protected function render(string $view, array $parameters = [], ?Response $response = null): Response
    {
        SingletonAdminControllersTest::$rendered = [$view, $parameters];

        return new Response('rendered');
    }

    protected function redirectTo(Request $request, object $object): RedirectResponse
    {
        return new RedirectResponse('/admin/edit');
    }

    protected function getBaseTemplate(): string
    {
        return 'base.html.twig';
    }

    protected function getParameter(string $name): array|bool|string|int|float|UnitEnum|null
    {
        return 'User-agent: *';
    }

    protected function redirectToRoute(string $route, array $parameters = [], int $status = 302): RedirectResponse
    {
        return new RedirectResponse($route);
    }
}
