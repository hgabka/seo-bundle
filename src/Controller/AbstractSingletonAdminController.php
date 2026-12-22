<?php

namespace Hgabka\SeoBundle\Controller;

use Doctrine\Persistence\ManagerRegistry;
use Exception;
use InvalidArgumentException;
use RuntimeException;
use Sonata\AdminBundle\Controller\CRUDController;
use Sonata\AdminBundle\Exception\LockException;
use Sonata\AdminBundle\Exception\ModelManagerException;
use Sonata\AdminBundle\Exception\ModelManagerThrowable;
use Symfony\Component\Form\Exception\LogicException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatorInterface;

use function count;

/**
 * The common part of the admin controllers of the entities that exist only once (the general seo, the robots.txt):
 * the create action edits the one entity (it is created when it does not exist yet), the other actions redirect to it.
 *
 * @template T of object
 *
 * @extends CRUDController<T>
 */
abstract class AbstractSingletonAdminController extends CRUDController
{
    protected ManagerRegistry $doctrine;

    protected TranslatorInterface $translator;

    #[Required]
    public function setDoctrine(ManagerRegistry $doctrine): static
    {
        $this->doctrine = $doctrine;

        return $this;
    }

    #[Required]
    public function setTranslator(TranslatorInterface $translator): static
    {
        $this->translator = $translator;

        return $this;
    }

    /**
     * @throws Exception
     * @throws InvalidArgumentException
     * @throws LogicException
     * @throws ModelManagerThrowable
     * @throws RuntimeException
     * @throws \LogicException
     * @throws \Symfony\Component\Form\Exception\RuntimeException
     */
    public function createAction(Request $request): Response
    {
        // the key used to look up the template
        $templateKey = 'edit';

        $existingObject = $this->findSubject();
        $isSaved = null !== $existingObject;
        $existingObject ??= $this->createSubject();
        $this->admin->checkAccess('edit', $existingObject);
        $this->prepareSubject($existingObject);
        $preResponse = $this->preEdit($request, $existingObject);
        if (null !== $preResponse) {
            return $preResponse;
        }

        $this->admin->setSubject($existingObject);
        $objectId = $this->admin->getNormalizedIdentifier($existingObject);

        $form = $this->admin->getForm();

        if (0 === count($form->all())) {
            throw new RuntimeException('No editable field defined. Did you forget to implement the "configureFormFields" method?');
        }

        $form->setData($existingObject);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $isFormValid = $form->isValid();

            // persist if the form was valid and if in preview mode the preview was approved
            if ($isFormValid && (!$this->isInPreviewMode($request) || $this->isPreviewApproved($request))) {
                $submittedObject = $form->getData();
                $this->admin->setSubject($submittedObject);

                try {
                    $existingObject = $this->admin->update($submittedObject);

                    if ($this->isXmlHttpRequest($request)) {
                        return $this->renderJson([
                            'result' => 'ok',
                            'objectId' => $objectId,
                            'objectName' => $this->escapeHtml($this->admin->toString($existingObject)),
                        ], 200, []);
                    }

                    $this->addFlash(
                        'sonata_flash_success',
                        $this->translator->trans(
                            'flash_edit_success',
                            ['%name%' => $this->escapeHtml($this->admin->toString($existingObject))],
                            'SonataAdminBundle'
                        )
                    );

                    // redirect to edit mode
                    return $this->redirectTo($request, $existingObject);
                } catch (ModelManagerException $e) {
                    $this->handleModelManagerException($e);

                    $isFormValid = false;
                } catch (LockException) {
                    $this->addFlash('sonata_flash_error', $this->translator->trans('flash_lock_error', [
                        '%name%' => $this->escapeHtml($this->admin->toString($existingObject)),
                        '%link_start%' => '<a href="' . $this->admin->generateObjectUrl('edit', $existingObject) . '">',
                        '%link_end%' => '</a>',
                    ], 'SonataAdminBundle'));
                }
            }

            // show an error message if the form failed validation
            if (!$isFormValid) {
                if (!$this->isXmlHttpRequest($request)) {
                    $this->addFlash(
                        'sonata_flash_error',
                        $this->translator->trans(
                            'flash_edit_error',
                            ['%name%' => $this->escapeHtml($this->admin->toString($existingObject))],
                            'SonataAdminBundle'
                        )
                    );
                }
            } elseif ($this->isPreviewRequested($request)) {
                // enable the preview template if the form was valid and preview was requested
                $templateKey = 'preview';
                $this->admin->getShow();
            }
        }

        $formView = $form->createView();
        $template = $this->admin->getTemplateRegistry()->getTemplate($templateKey);

        if (!$isSaved) {
            $this->addFlash(
                'sonata_flash_info',
                $this->translator->trans($this->getUnsavedWarning())
            );
        }

        return $this->render($template, [
            'action' => 'edit',
            'form' => $formView,
            'object' => $existingObject,
            'objectId' => $objectId,
        ]);
    }

    public function editAction(Request $request): Response
    {
        return $this->redirect($this->admin->generateUrl('create'));
    }

    public function listAction(Request $request): Response
    {
        return $this->redirectToRoute('sonata_admin_dashboard');
    }

    public function deleteAction(Request $request): Response
    {
        return $this->redirect($this->admin->generateUrl('create'));
    }

    /**
     * @return null|T the stored entity, null when it does not exist yet
     */
    abstract protected function findSubject(): ?object;

    /**
     * @return T a new entity
     */
    abstract protected function createSubject(): object;

    /**
     * @return string the translation key of the info message that is shown until the entity is stored
     */
    abstract protected function getUnsavedWarning(): string;

    /**
     * Gives the entity default values before it is edited.
     *
     * @param T $subject
     */
    protected function prepareSubject(object $subject): void
    {
    }
}
