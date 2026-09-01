<?php

namespace Xfix\Myriad\Platform\Facebook;

use Xfix\Myriad\Platform\Facebook\AdCampaign;

interface AdsInterface
{
    public function createCampaign(array $data): AdCampaign;
    public function updateCampaign(string $id, array $data): bool;
    public function pauseCampaign(string $id): bool;
    public function getInsights(string $campaignId): array;
}