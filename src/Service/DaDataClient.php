<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class DaDataClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $apiToken,
        private readonly string $endpoint,
    ) {
    }

    public function findByInn(string $inn): ?DaDataParty
    {
        if ($this->apiToken === '') {
            throw new \RuntimeException('Не задан токен DaData (DADATA_API_TOKEN).');
        }

        try {
            $response = $this->httpClient->request('POST', $this->endpoint, [
                'headers' => [
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Token ' . $this->apiToken,
                ],
                'json' => ['query' => $inn],
                'timeout' => 10,
            ]);

            if ($response->getStatusCode() !== 200) {
                throw new \RuntimeException(sprintf('DaData вернула HTTP %d.', $response->getStatusCode()));
            }

            $payload = $response->toArray(false);
        } catch (HttpExceptionInterface $e) {
            throw new \RuntimeException('Не удалось получить ответ от DaData: ' . $e->getMessage(), 0, $e);
        }

        $suggestion = $payload['suggestions'][0] ?? null;
        if ($suggestion === null) {
            return null;
        }

        return $this->mapSuggestion($suggestion);
    }

    private function mapSuggestion(array $suggestion): DaDataParty
    {
        $data = $suggestion['data'] ?? [];

        $inn = (string) ($data['inn'] ?? '');
        $type = $data['type'] ?? null;
        $name = $this->extractName($data, $type, (string) ($suggestion['value'] ?? ''));
        $active = ($data['state']['status'] ?? null) === 'ACTIVE';

        [$okvedCode, $okvedName] = $this->extractOkved($data);

        return new DaDataParty($inn, $name, $active, $okvedCode, $okvedName);
    }

    private function extractName(array $data, ?string $type, string $fallback): string
    {
        if ($type === 'INDIVIDUAL') {
            $fio = $data['fio'] ?? [];
            $parts = array_filter([
                $fio['surname'] ?? null,
                $fio['name'] ?? null,
                $fio['patronymic'] ?? null,
            ]);

            if (!empty($parts)) {
                return 'ИП ' . $this->toTitleCase(implode(' ', $parts));
            }
        }

        $short = $data['name']['short_with_opf'] ?? $data['name']['full_with_opf'] ?? $fallback;

        return $this->normalizeLegalName($short);
    }

    private function extractOkved(array $data): array
    {
        $code = $data['okved'] ?? null;
        if (!is_string($code) || $code === '') {
            return [null, null];
        }

        $name = null;
        foreach ($data['okveds'] ?? [] as $okved) {
            if (($okved['code'] ?? null) === $code) {
                $name = $okved['name'] ?? null;
                break;
            }
        }

        return [$code, is_string($name) ? $name : null];
    }

    private function normalizeLegalName(string $value): string
    {
        $value = trim(str_replace(['"', '«', '»'], '', $value));
        if ($value === '') {
            return $value;
        }

        if (preg_match('/^(\S+)\s+(.+)$/u', $value, $m)) {
            $rest = mb_strtolower($m[2], 'UTF-8');
            return $m[1] . ' ' . mb_strtoupper(mb_substr($rest, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($rest, 1, null, 'UTF-8');
        }

        return $value;
    }

    private function toTitleCase(string $value): string
    {
        return mb_convert_case(mb_strtolower($value, 'UTF-8'), MB_CASE_TITLE, 'UTF-8');
    }
}
