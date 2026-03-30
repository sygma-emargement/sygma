<?php

namespace App\Exceptions\Emargement;

use Exception;
use Illuminate\Http\JsonResponse;

class TropEloigneException extends Exception
{
    public function __construct()
    {
        parent::__construct('Vous êtes trop éloigné du lieu de cours.');
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 422);
    }
}
