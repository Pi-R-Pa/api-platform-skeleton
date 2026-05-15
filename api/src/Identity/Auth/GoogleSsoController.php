<?php

declare(strict_types=1);

namespace App\Identity\Auth;

use App\Identity\Entity\User;
use App\Identity\Repository\UserRepositoryInterface;
use App\Identity\ValueObject\Email;
use App\Technical\Security\XssGuard;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class GoogleSsoController
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly JWTTokenManagerInterface $jwtManager,
        private readonly HttpClientInterface $httpClient,
        private readonly XssGuard $xssGuard,
        private readonly string $googleClientId,
        private readonly string $googleClientSecret,
    ) {
    }

    #[Route('/auth/sso/google', name: 'auth_sso_google', methods: ['POST'])]
    public function __invoke(Request $request): JsonResponse
    {
        $data        = json_decode($request->getContent(), true);
        $code        = $data['code']        ?? null;
        $redirectUri = $data['redirectUri'] ?? null;

        if (!$code || !$redirectUri) {
            throw new BadRequestHttpException('Missing code or redirectUri parameter.');
        }

        $code        = $this->xssGuard->rejectHtml($code, 'code');
        $redirectUri = $this->xssGuard->rejectHtml($redirectUri, 'redirectUri');

        // Exchange authorization code for tokens
        $response = $this->httpClient->request('POST', 'https://oauth2.googleapis.com/token', [
            'body' => [
                'client_id'     => $this->googleClientId,
                'client_secret' => $this->googleClientSecret,
                'code'          => $code,
                'redirect_uri'  => $redirectUri,
                'grant_type'    => 'authorization_code',
            ],
        ]);

        if (Response::HTTP_OK !== $response->getStatusCode()) {
            throw new BadRequestHttpException('Failed to exchange Google authorization code.');
        }

        $tokens = $response->toArray();

        $idToken = $tokens['id_token'] ?? null;
        if (!$idToken) {
            throw new BadRequestHttpException('No id_token in Google token response.');
        }

        // Decode JWT payload (signature already verified via HTTPS exchange with Google)
        $parts = explode('.', $idToken);
        if (3 !== count($parts)) {
            throw new BadRequestHttpException('Malformed Google id_token.');
        }

        $decoded = base64_decode(str_pad(
            strtr($parts[1], '-_', '+/'),
            strlen($parts[1]) + (4 - strlen($parts[1]) % 4) % 4,
            '=',
        ), true);

        if (false === $decoded) {
            throw new BadRequestHttpException('Malformed Google id_token.');
        }

        $payload = json_decode($decoded, true);

        if (!is_array($payload)) {
            throw new BadRequestHttpException('Could not decode Google id_token payload.');
        }

        if (($payload['aud'] ?? '') !== $this->googleClientId) {
            throw new BadRequestHttpException('Token audience mismatch.');
        }

        $googleId = $payload['sub']   ?? null;
        $emailStr = $payload['email'] ?? null;

        if (!$googleId || !$emailStr) {
            throw new BadRequestHttpException('Missing sub or email in Google id_token.');
        }

        $email = Email::fromString($emailStr);

        // Find existing user by Google ID or email
        $user = $this->userRepository->findByGoogleId($googleId);

        if (null === $user) {
            $user = $this->userRepository->findByEmail($email);
            if (null !== $user) {
                $user->linkGoogle($googleId);
                $this->userRepository->save($user);
            } else {
                $user = User::registerViaSso($email, googleId: $googleId);
                $this->userRepository->save($user);
            }
        }

        $token = $this->jwtManager->create($user);

        return new JsonResponse([
            'token' => $token,
            'user'  => [
                'uuid'  => $user->getUuid()->toString(),
                'email' => $user->getEmail()->toString(),
            ],
        ]);
    }
}
