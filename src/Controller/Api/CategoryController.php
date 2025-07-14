<?php
namespace App\Controller\Api;

use App\Entity\Category;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[Route('/api/categories')]
class CategoryController extends AbstractController
{
    #[Route('', name: 'get_categories', methods: ['GET'])]
    public function index(EntityManagerInterface $em): JsonResponse
    {
        $categories = $em->getRepository(Category::class)->findAll();

        $data = [];
        foreach ($categories as $category) {
            $data[] = [
                'id' => $category->getId(),
                'name' => $category->getName(),
                'image' => '/uploads/categories/' . $category->getImage(),
            ];
        }

        return $this->json($data);
    }

    #[Route('', name: 'create_category', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function create(Request $request, EntityManagerInterface $em): JsonResponse
    {
        /** @var UploadedFile|null $imageFile */
        $imageFile = $request->files->get('image'); // image = nom du champ
        $name = $request->request->get('name');

        if (!$name || !$imageFile) {
            return $this->json(['error' => 'Champs "name" et "image" requis'], 400);
        }

        // Nom de fichier unique
        $filename = uniqid().'.'.$imageFile->guessExtension();
        $imageFile->move('uploads/categories', $filename);
        $category->setImage($filename); // juste le nom du fichier

        $category = new Category();
        $category->setName($name);
        $category->setImage('/uploads/categories/'.$filename); // Stocker le chemin relatif

        $em->persist($category);
        $em->flush();

        return $this->json(['message' => 'Catégorie créée avec image'], 201);
    }

    #[Route('/{id}', name: 'get_category', methods: ['GET'])]
    public function show(int $id, EntityManagerInterface $em): JsonResponse
    {
        $category = $em->getRepository(Category::class)->find($id);

        if (!$category) {
            return $this->json(['error' => 'Catégorie introuvable'], 404);
        }

        return $this->json([
            'id' => $category->getId(),
            'name' => $category->getName(),
            'image' => '/uploads/categories/' . $category->getImage(),
        ]);
    }

    #[Route('/{id}', name: 'update_category', methods: ['PUT'])]
    #[IsGranted('ROLE_ADMIN')]
    public function update(int $id, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $category = $em->getRepository(Category::class)->find($id);
        if (!$category) {
            return $this->json(['error' => 'Catégorie introuvable'], 404);
        }

        $name = $request->request->get('name');
        if ($name) {
            $category->setName($name);
        }

        /** @var UploadedFile|null $imageFile */
        $imageFile = $request->files->get('image');
        if ($imageFile) {
            $filename = uniqid().'.'.$imageFile->guessExtension();
            $imageFile->move('uploads/categories', $filename);
            $category->setImage($filename); // juste le nom du fichier
        }

        $em->flush();

        return $this->json(['message' => 'Catégorie mise à jour']);
    }

    #[Route('/{id}', name: 'delete_category', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
    public function delete(int $id, EntityManagerInterface $em): JsonResponse
    {
        $category = $em->getRepository(Category::class)->find($id);
        if (!$category) {
            return $this->json(['error' => 'Catégorie introuvable'], 404);
        }

        $em->remove($category);
        $em->flush();

        return $this->json(['message' => 'Catégorie supprimée avec succès']);
    }
}

