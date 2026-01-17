<?php
class CRMService
{
    /** @var string */
    private string $token;

    /** @var string */
    private string $baseUrl = 'https://api.hubapi.com/crm/v3/objects/contacts';

    public function __construct()
    {
        // Đọc từ biến môi trường CRM_Service
        $this->token = getenv('CRM_Service') ?: '';
        if ($this->token === '') {
            throw new \RuntimeException('⚠️  Chưa cấu hình CRM_Service trong .env');
        }
    }

    /* --- phần còn lại giữ nguyên --- */

    public function getContacts($limit = 10)
    {
        $url = $this->baseUrl . '?limit=' . $limit;
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER     => [
                "Authorization: Bearer {$this->token}",
                'Content-Type: application/json'
            ],
            CURLOPT_RETURNTRANSFER => true
        ]);
        $response = curl_exec($ch);
        curl_close($ch);

        $data = json_decode($response, true);

        $contacts = [];
        foreach ($data['results'] ?? [] as $item) {
            $p = $item['properties'];
            $contacts[] = [
                'id'    => $item['id'],
                'name'  => trim(($p['firstname'] ?? '') . ' ' . ($p['lastname'] ?? '')),
                'email' => $p['email'] ?? '',
                'phone' => $p['phone'] ?? '',
            ];
        }
        return $contacts;
    }

    public function createContact($fullName, $email, $phone = '')
    {
        $data = [
            'properties' => [
                'firstname' => $fullName,
                'email'     => $email,
                'phone'     => $phone
            ]
        ];
        $ch = curl_init($this->baseUrl);
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER     => [
                "Authorization: Bearer {$this->token}",
                'Content-Type: application/json'
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($data)
        ]);
        $response = curl_exec($ch);
        curl_close($ch);

        return json_decode($response, true);
    }
}
