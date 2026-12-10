<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\Exception\OAuthServerException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response as Psr7Response;

use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        return $this->requestToken([
            'grant_type' => 'password',
            'username' => $data['email'],
            'password' => $data['password'],
            'scope' => '',
        ]);
    }

    public function refresh(Request $request): JsonResponse
    {
        $data = $request->validate(['refresh_token' => ['required', 'string']]);

        return $this->requestToken([
            'grant_type' => 'refresh_token',
            'refresh_token' => $data['refresh_token'],
            'scope' => '',
        ]);
    }

    public function logout(Request $request)
    {
        // Al revocar el access token, su refresh token deja de ser válido
        $request->user()->token()->revoke();
        return response()->noContent();
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('profile');

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'profile' => $user->profile,
            'roles' => $user->getRoleNames(),
            'permissions' => $user->getAllPermissions()->pluck('name'),
        ]);
    }

    private function requestToken(array $params): JsonResponse
    {
        $payload = array_merge($params, [
            'client_id' => config('services.passport.client_id'),
            'client_secret' => config('services.passport.client_secret'),
        ]);
        $psrRequest = (new Psr17Factory)->createServerRequest('POST', '/oauth/token')->withParsedBody($payload);
        try {
            $psrResponse = app(AuthorizationServer::class)->respondToAccessTokenRequest($psrRequest, new Psr7Response);
        } catch (OAuthServerException $e) {
            \Log::warning('oauth/token rechazado', [
                'error' => $e->getErrorType(),
                'message' => $e->getMessage(),
                'hint' => $e->getHint(),
            ]);
            return response()->json(['message' => 'Credenciales inválidas o sesión expirada.'], 401);
        }
        return response()->json(json_decode((string) $psrResponse->getBody(), true));
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:api'],
            'password' => ['required', 'confirmed', 'different:current_password',
                Password::min(8)->letters()->numbers()],
        ]);
        $user = $request->user();
        $user->update(['password' => $data['password']]);
        // Cierra todas las sesiones: el usuario debe iniciar sesión con la clave nueva
        $user->tokens()->get()->each->revoke();
        return response()->json(['message' => 'Clave actualizada. Inicia sesión de nuevo.']);
    }
}