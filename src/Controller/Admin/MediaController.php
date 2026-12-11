<?php

namespace App\Controller\Admin;

use App\Entity\Media;
use App\Entity\User;
use App\Form\MediaType;
use App\Repository\MediaRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MediaController extends AbstractController
{
    public function __construct(
        private readonly string $uploadsDirectory,
    ) {
    }

    #[Route('/admin/media', name: 'admin_media_index', methods: ['GET'])]
    public function index(Request $request, MediaRepository $mediaRepository): Response
    {
        $page = $request->query->getInt('page', 1);
        $user = null;

        if (!$this->isGranted('ROLE_ADMIN')) {
            $user = $this->getUser();
            if (!$user instanceof User) {
                throw $this->createAccessDeniedException();
            }
        }

        $medias = $mediaRepository->findPaginatedByUser($user, $page);
        $total = $mediaRepository->countByUser($user);

        return $this->render('admin/media/index.html.twig', [
            'medias' => $medias,
            'total' => $total,
            'page' => $page,
            'user' => $user,
        ]);
    }

    #[Route('/admin/media/add', name: 'admin_media_add', methods: ['POST', 'GET'])]
    public function add(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $media = new Media();
        $form = $this->createForm(MediaType::class, $media, ['is_admin' => $this->isGranted('ROLE_ADMIN')]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $media->getFile();
            if ($file === null) {
                throw new \LogicException('A valid uploaded file is required.');
            }

            if (!$this->isGranted('ROLE_ADMIN')) {
                $media->setUser($user);
            }

            if (!is_dir($this->uploadsDirectory)) {
                mkdir($this->uploadsDirectory, 0775, true);
            }

            $filename = md5(uniqid('', true)) . '.' . $file->guessExtension();
            $media->setPath('uploads/' . $filename);
            $file->move($this->uploadsDirectory, $filename);
            $entityManager->persist($media);
            $entityManager->flush();

            return $this->redirectToRoute('admin_media_index');
        }

        return $this->render('admin/media/add.html.twig', ['form' => $form->createView(), 'user' => $user]);
    }

    #[Route('/admin/media/delete/{id}', name: 'admin_media_delete', methods: ['POST'])]
    public function delete(Request $request, Media $media, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $token = $request->request->get('_csrf_token');
        if (!\is_string($token) || !$this->isCsrfTokenValid('delete-media-'.$media->getId(), $token)) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        if ($media->getUser() !== $user && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createAccessDeniedException();
        }

        $title = $media->getTitle();
        $entityManager->remove($media);
        $entityManager->flush();

        $this->addFlash('success', sprintf('Le média « %s » a été supprimé.', $title));

        return $this->redirectToRoute('admin_media_index');
    }
}