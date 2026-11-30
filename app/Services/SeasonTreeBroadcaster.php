<?php

namespace App\Services;

use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SeasonTreeBroadcaster extends PusherBroadcaster
{
    /** @param Request $request */
    #[\Override]
    public function validAuthenticationResponse($request, $result): array|JsonResponse
    {
        if (str_starts_with($request->channel_name, 'presence-season-tree.')
            && is_array($result) && ($result['alias'] ?? false) === true) {
            // Reverb exposes the signed member ID alongside the display metadata.
            return $this->decodePusherResponse($request, $this->getPusher()->authorizePresenceChannel(
                $request->channel_name, $request->socket_id, $result['id'], $result,
            ));
        }

        return parent::validAuthenticationResponse($request, $result);
    }
}
