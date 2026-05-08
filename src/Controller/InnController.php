<?php

namespace App\Controller;

use App\Entity\Organization;
use App\Repository\OrganizationRepository;
use App\Service\DaDataClient;
use App\Service\DaDataParty;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class InnController extends AbstractController
{
    public function __construct(
        private readonly DaDataClient $daDataClient,
        private readonly OrganizationRepository $organizations,
    ) {
    }

    #[Route('/api/inn', name: 'api_inn_check', methods: ['POST'])]
    public function check(Request $request): JsonResponse
    {
        try {
            $payload = json_decode($request->getContent(), true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return $this->json(['error' => 'Некорректный JSON: ' . $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        $inn = is_array($payload) ? trim((string) ($payload['inn'] ?? '')) : '';
        if (!preg_match('/^(\d{10}|\d{12})$/', $inn)) {
            return $this->json(
                ['error' => 'ИНН должен содержать 10 или 12 цифр.'],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        try {
            $party = $this->daDataClient->findByInn($inn);
        } catch (\RuntimeException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_GATEWAY);
        }

        if ($party === null) {
            return $this->json(
                ['error' => 'Организация с таким ИНН не найдена.'],
                Response::HTTP_NOT_FOUND,
            );
        }

        $organization = $this->saveParty($inn, $party);

        return $this->json([
            'inn' => $organization->getInn(),
            'name' => $organization->getName(),
            'active' => $organization->isActive(),
            'okved' => $organization->getOkvedCode() === null ? null : [
                'code' => $organization->getOkvedCode(),
                'name' => $organization->getOkvedName(),
            ],
        ]);
    }

    private function saveParty(string $inn, DaDataParty $party): Organization
    {
        $organization = $this->organizations->findByInn($inn) ?? new Organization($inn);

        $organization->setName($party->name);
        $organization->setActive($party->active);
        $organization->setOkvedCode($party->okvedCode);
        $organization->setOkvedName($party->okvedName);
        $organization->touch();

        $this->organizations->save($organization);

        return $organization;
    }
}
