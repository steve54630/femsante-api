<?php

namespace App\Http\Controllers\User;

use App\Http\Request\User\DeleteAccountRequest;
use App\Services\User\DeleteAccountService;

class DeleteAccountController
{
    private DeleteAccountService $service;

    public function __construct(DeleteAccountService $service)
    {
        $this->service = $service;
    }

    public function __invoke(DeleteAccountRequest $request)
    {
        $result = $this->service->__invoke($request);
        return response()->json($result, $result['http_code']);
    }
}
